<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use Database\Factories\EducationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'kind',
    'organization_name',
    'program_name',
    'status',
    'start_date',
    'end_date',
    'description',
])]
class Education extends Model
{
    /** @use HasFactory<EducationFactory> */
    use HasFactory;

    protected $table = 'education';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => EducationKind::class,
            'status' => EducationStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
