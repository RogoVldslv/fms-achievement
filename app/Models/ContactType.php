<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContactValueType;
use Database\Factories\ContactTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'label', 'value_type', 'url_prefix', 'is_active'])]
class ContactType extends Model
{
    /** @use HasFactory<ContactTypeFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value_type' => ContactValueType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<UserContact, $this>
     */
    public function userContacts(): HasMany
    {
        return $this->hasMany(UserContact::class);
    }
}
