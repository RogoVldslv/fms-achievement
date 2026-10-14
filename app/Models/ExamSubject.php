<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ExamSubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name'])]
class ExamSubject extends Model
{
    /** @use HasFactory<ExamSubjectFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return HasMany<AchievementExamResult, $this>
     */
    public function examResults(): HasMany
    {
        return $this->hasMany(AchievementExamResult::class);
    }
}
