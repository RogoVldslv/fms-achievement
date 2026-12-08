<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContactValueType;
use Database\Factories\UserContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'contact_type_id', 'value'])]
class UserContact extends Model
{
    /** @use HasFactory<UserContactFactory> */
    use HasFactory;

    public function formattedValue(): string
    {
        if ($this->contactType?->value_type === ContactValueType::Telegram) {
            return '@'.ltrim($this->value, '@');
        }

        return $this->value;
    }

    public function href(): ?string
    {
        $type = $this->contactType;
        if (! $type instanceof ContactType) {
            return null;
        }

        if (filled($type->url_prefix)) {
            $handle = $type->value_type === ContactValueType::Telegram
                ? ltrim($this->value, '@')
                : $this->value;

            return $type->url_prefix.$handle;
        }

        return match ($type->value_type) {
            ContactValueType::Email => 'mailto:'.$this->value,
            ContactValueType::Phone => 'tel:'.$this->value,
            ContactValueType::Telegram => 'https://t.me/'.ltrim($this->value, '@'),
            ContactValueType::Url => (str_starts_with($this->value, 'http://') || str_starts_with($this->value, 'https://'))
                ? $this->value
                : null,
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ContactType, $this>
     */
    public function contactType(): BelongsTo
    {
        return $this->belongsTo(ContactType::class);
    }
}
