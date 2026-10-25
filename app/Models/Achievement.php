<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use Database\Factories\AchievementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'kind',
    'title',
    'description',
    'year',
    'moderation_status',
    'rejection_reason',
    'verified_at',
    'verified_by_admin_id',
    'rejected_at',
    'rejected_by_admin_id',
])]
class Achievement extends Model
{
    /** @use HasFactory<AchievementFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AchievementKind::class,
            'moderation_status' => AchievementModerationStatus::class,
            'year' => 'integer',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_admin_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function rejectedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_admin_id');
    }

    /**
     * @return HasOne<AchievementExamResult, $this>
     */
    public function examResult(): HasOne
    {
        return $this->hasOne(AchievementExamResult::class);
    }

    /**
     * @return HasOne<AchievementDetail, $this>
     */
    public function detail(): HasOne
    {
        return $this->hasOne(AchievementDetail::class);
    }

    /**
     * @return HasMany<AchievementEvidence, $this>
     */
    public function evidence(): HasMany
    {
        return $this->hasMany(AchievementEvidence::class);
    }
}
