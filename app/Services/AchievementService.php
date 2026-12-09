<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\AchievementEvidence;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AchievementService
{
    public function __construct(
        private readonly UserScoreService $userScoreService,
    ) {}

    /**
     * @param  array{
     *     kind: AchievementKind|int|string,
     *     title: string,
     *     description?: ?string,
     *     year?: int|string|null,
     *     result?: ?string,
     *     evidence?: array<int, array{url?: ?string, file_path?: ?string}>
     * }  $data
     */
    public function create(User $user, array $data): Achievement
    {
        return DB::transaction(function () use ($user, $data): Achievement {
            $kind = $this->resolveKind($data['kind']);
            $moderationPayload = $this->initialModerationPayload($user);
            $title = $this->resolveTitle($kind, $data);

            $achievement = Achievement::query()->create([
                'user_id' => $user->id,
                'kind' => $kind,
                'title' => $title,
                'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
                'year' => filled($data['year'] ?? null) ? (int) $data['year'] : null,
                ...$moderationPayload,
            ]);

            $this->syncDetail($achievement, $kind, $data['result'] ?? null);
            $this->syncEvidence($achievement, $data['evidence'] ?? []);
            $this->userScoreService->recalculate($user);

            return $achievement->fresh(['detail', 'evidence']) ?? $achievement;
        });
    }

    /**
     * @param  array{
     *     kind?: AchievementKind|int|string,
     *     title?: ?string,
     *     description?: ?string,
     *     year?: int|string|null,
     *     result?: ?string,
     *     evidence?: array<int, array{url?: ?string, file_path?: ?string}>
     * }  $data
     *
     * @throws AuthorizationException
     */
    public function update(User $user, Achievement $achievement, array $data): Achievement
    {
        if ($achievement->user_id !== $user->id) {
            throw new AuthorizationException('Вы можете редактировать только свои достижения.');
        }

        return DB::transaction(function () use ($user, $achievement, $data): Achievement {
            $locked = Achievement::query()->lockForUpdate()->findOrFail($achievement->id);

            $kind = isset($data['kind']) ? $this->resolveKind($data['kind']) : $locked->kind;
            $moderationPayload = $this->moderationPayloadOnUpdate($user);
            $title = $this->resolveTitle($kind, $data, $locked->title);

            $locked->update([
                'kind' => $kind,
                'title' => $title,
                'description' => array_key_exists('description', $data)
                    ? (filled($data['description']) ? trim((string) $data['description']) : null)
                    : $locked->description,
                'year' => array_key_exists('year', $data)
                    ? (filled($data['year']) ? (int) $data['year'] : null)
                    : $locked->year,
                ...$moderationPayload,
            ]);

            if (array_key_exists('result', $data) || isset($data['kind'])) {
                $this->syncDetail($locked, $kind, $data['result'] ?? $locked->detail?->result);
            }

            if (array_key_exists('evidence', $data)) {
                $this->syncEvidence($locked, $data['evidence'] ?? []);
            }

            $this->userScoreService->recalculate($user);

            return $locked->fresh(['detail', 'evidence']) ?? $locked;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $user, Achievement $achievement): void
    {
        if ($achievement->user_id !== $user->id) {
            throw new AuthorizationException('Вы можете удалять только свои достижения.');
        }

        DB::transaction(function () use ($user, $achievement): void {
            $filePaths = $achievement->evidence()
                ->whereNotNull('file_path')
                ->pluck('file_path')
                ->all();

            $achievement->delete();
            $this->userScoreService->recalculate($user);

            foreach ($filePaths as $path) {
                if (is_string($path) && $path !== '') {
                    Storage::disk('public')->delete($path);
                }
            }
        });
    }

    private function resolveKind(AchievementKind|int|string $kind): AchievementKind
    {
        return $kind instanceof AchievementKind ? $kind : AchievementKind::from((int) $kind);
    }

    /**
     * @return array<string, mixed>
     */
    private function initialModerationPayload(User $user): array
    {
        if ($user->isAlumnus()) {
            return [
                'moderation_status' => AchievementModerationStatus::Approved,
                'rejection_reason' => null,
                'verified_at' => now(),
                'verified_by_admin_id' => null,
                'rejected_at' => null,
                'rejected_by_admin_id' => null,
            ];
        }

        return [
            'moderation_status' => AchievementModerationStatus::Pending,
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by_admin_id' => null,
            'rejected_at' => null,
            'rejected_by_admin_id' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function moderationPayloadOnUpdate(User $user): array
    {
        if ($user->isAlumnus()) {
            return [
                'moderation_status' => AchievementModerationStatus::Approved,
                'rejection_reason' => null,
                'verified_at' => now(),
                'verified_by_admin_id' => null,
                'rejected_at' => null,
                'rejected_by_admin_id' => null,
            ];
        }

        return [
            'moderation_status' => AchievementModerationStatus::Pending,
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by_admin_id' => null,
            'rejected_at' => null,
            'rejected_by_admin_id' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveTitle(AchievementKind $kind, array $data, ?string $fallbackTitle = null): string
    {
        $title = trim((string) ($data['title'] ?? ''));

        if ($title !== '') {
            return $title;
        }

        return $fallbackTitle ?? $kind->label();
    }

    private function syncDetail(Achievement $achievement, AchievementKind $kind, ?string $result): void
    {
        AchievementDetail::query()->updateOrCreate(
            ['achievement_id' => $achievement->id],
            [
                'achievement_kind' => $kind,
                'result' => filled($result) ? trim($result) : null,
            ],
        );
    }

    /**
     * @param  array<int, array{url?: ?string, file_path?: ?string}>  $evidenceItems
     */
    private function syncEvidence(Achievement $achievement, array $evidenceItems): void
    {
        $oldPaths = $achievement->evidence()
            ->whereNotNull('file_path')
            ->pluck('file_path')
            ->all();

        $newPaths = [];

        AchievementEvidence::query()->where('achievement_id', $achievement->id)->delete();

        foreach ($evidenceItems as $item) {
            $url = filled($item['url'] ?? null) ? trim((string) $item['url']) : null;
            $filePath = filled($item['file_path'] ?? null) ? trim((string) $item['file_path']) : null;

            if ($url === null && $filePath === null) {
                continue;
            }

            if ($filePath !== null) {
                $newPaths[] = $filePath;
            }

            AchievementEvidence::query()->create([
                'achievement_id' => $achievement->id,
                'url' => $url,
                'file_path' => $filePath,
            ]);
        }

        foreach (array_diff($oldPaths, $newPaths) as $removedPath) {
            if (is_string($removedPath) && $removedPath !== '') {
                Storage::disk('public')->delete($removedPath);
            }
        }
    }
}
