<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Models\Education;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class EducationService
{
    /**
     * @param  array<int, array{
     *     id?: int|string|null,
     *     kind: EducationKind|int|string,
     *     organization_name: string,
     *     program_name?: ?string,
     *     status: EducationStatus|int|string,
     *     start_date: string,
     *     end_date?: ?string,
     *     description?: ?string
     * }>  $items
     *
     * @throws AuthorizationException
     */
    public function syncForAlumnus(User $user, array $items): void
    {
        if (! $user->isAlumnus()) {
            throw new AuthorizationException('Добавлять образование могут только выпускники.');
        }

        DB::transaction(function () use ($user, $items): void {
            $keptIds = [];

            foreach ($items as $item) {
                $organizationName = trim((string) ($item['organization_name'] ?? ''));
                if ($organizationName === '') {
                    continue;
                }

                $kind = $item['kind'] instanceof EducationKind
                    ? $item['kind']
                    : EducationKind::from((int) $item['kind']);

                $status = $item['status'] instanceof EducationStatus
                    ? $item['status']
                    : EducationStatus::from((int) $item['status']);

                $payload = [
                    'kind' => $kind,
                    'organization_name' => $organizationName,
                    'program_name' => filled($item['program_name'] ?? null) ? trim((string) $item['program_name']) : null,
                    'status' => $status,
                    'start_date' => $item['start_date'],
                    'end_date' => filled($item['end_date'] ?? null) ? $item['end_date'] : null,
                    'description' => filled($item['description'] ?? null) ? trim((string) $item['description']) : null,
                ];

                $existingId = isset($item['id']) ? (int) $item['id'] : null;

                if ($existingId !== null && $existingId > 0) {
                    $education = Education::query()
                        ->where('user_id', $user->id)
                        ->find($existingId);

                    if ($education instanceof Education) {
                        $education->update($payload);
                        $keptIds[] = $education->id;

                        continue;
                    }
                }

                $created = Education::query()->create([
                    'user_id' => $user->id,
                    ...$payload,
                ]);

                $keptIds[] = $created->id;
            }

            Education::query()
                ->where('user_id', $user->id)
                ->when($keptIds !== [], fn ($query) => $query->whereNotIn('id', $keptIds))
                ->delete();
        });
    }
}
