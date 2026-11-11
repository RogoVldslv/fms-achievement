<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ExamResult;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class ExamResultService
{
    /**
     * @param  array{exam_subject_id: int|string, score: int|string}  $data
     */
    public function create(User $user, array $data): ExamResult
    {
        $examResult = ExamResult::query()->create([
            'user_id' => $user->id,
            'exam_subject_id' => (int) $data['exam_subject_id'],
            'score' => (int) $data['score'],
        ]);

        return $examResult->fresh('examSubject') ?? $examResult;
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $user, ExamResult $examResult): void
    {
        if ($examResult->user_id !== $user->id) {
            throw new AuthorizationException('Вы можете удалять только свои баллы ЕГЭ.');
        }

        $examResult->delete();
    }
}
