<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AchievementEvidenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['achievement_id', 'url', 'file_path'])]
class AchievementEvidence extends Model
{
    /** @use HasFactory<AchievementEvidenceFactory> */
    use HasFactory;

    protected $table = 'achievement_evidence';

    /**
     * @return BelongsTo<Achievement, $this>
     */
    public function achievement(): BelongsTo
    {
        return $this->belongsTo(Achievement::class);
    }
}
