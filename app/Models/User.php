<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\ContactVisibility;
use App\Enums\MembershipType;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'role',
    'email',
    'password',
    'first_name',
    'last_name',
    'middle_name',
    'avatar_path',
    'bio',
    'membership_type',
    'school_graduation_year',
    'profile_visibility',
    'contact_visibility',
    'score',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'membership_type' => MembershipType::class,
            'school_graduation_year' => 'integer',
            'profile_visibility' => ProfileVisibility::class,
            'contact_visibility' => ContactVisibility::class,
            'score' => 'float',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPupil(): bool
    {
        return $this->membership_type === MembershipType::Pupil;
    }

    public function isAlumnus(): bool
    {
        return $this->membership_type === MembershipType::Alumnus;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'cabinet' => true,
            default => $this->isAdmin(),
        };
    }

    public function avatarUrl(): ?string
    {
        if (blank($this->avatar_path)) {
            return null;
        }

        if (str_starts_with($this->avatar_path, 'http://') || str_starts_with($this->avatar_path, 'https://')) {
            return $this->avatar_path;
        }

        if (str_starts_with($this->avatar_path, 'images/')) {
            return asset($this->avatar_path);
        }

        return Storage::disk('public')->url($this->avatar_path);
    }

    public function getFilamentName(): string
    {
        return $this->fullName();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatarUrl();
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->last_name,
            $this->first_name,
            $this->middle_name,
        ])));
    }

    public function initials(): string
    {
        return mb_strtoupper(
            mb_substr(trim($this->last_name), 0, 1)
            .mb_substr(trim($this->first_name), 0, 1)
        );
    }

    /**
     * @return HasMany<Education, $this>
     */
    public function educations(): HasMany
    {
        return $this->hasMany(Education::class);
    }

    /**
     * @return HasMany<Achievement, $this>
     */
    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class);
    }

    /**
     * @return HasMany<ExamResult, $this>
     */
    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    /**
     * @return HasMany<Achievement, $this>
     */
    public function verifiedAchievements(): HasMany
    {
        return $this->hasMany(Achievement::class, 'verified_by_admin_id');
    }

    /**
     * @return HasMany<Achievement, $this>
     */
    public function rejectedAchievements(): HasMany
    {
        return $this->hasMany(Achievement::class, 'rejected_by_admin_id');
    }

    /**
     * @return HasMany<UserContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(UserContact::class);
    }

    /**
     * @return HasMany<ContactRequest, $this>
     */
    public function sentContactRequests(): HasMany
    {
        return $this->hasMany(ContactRequest::class, 'from_user_id');
    }

    /**
     * @return HasMany<ContactRequest, $this>
     */
    public function receivedContactRequests(): HasMany
    {
        return $this->hasMany(ContactRequest::class, 'to_user_id');
    }
}
