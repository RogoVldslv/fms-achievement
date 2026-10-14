<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AchievementKind;
use Database\Factories\AchievementDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['achievement_id', 'achievement_kind', 'result'])]
class AchievementDetail extends Model
{
    /** @use HasFactory<AchievementDetailFactory> */
    use HasFactory;

    protected $primaryKey = 'achievement_id';

    public $incrementing = false;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'achievement_kind' => AchievementKind::class,
        ];
    }

    /**
     * @return BelongsTo<Achievement, $this>
     */
    public function achievement(): BelongsTo
    {
        return $this->belongsTo(Achievement::class);
    }
}
