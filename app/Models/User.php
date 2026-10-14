<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\ContactVisibility;
use App\Enums\MembershipType;
use App\Enums\ProfileStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'role',
    'email',
    'password',
    'first_name',
    'last_name',
    'middle_name',
    'avatar_path',
    'bio',
    'profile_status',
    'membership_type',
    'school_graduation_year',
    'contact_visibility',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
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
            'profile_status' => ProfileStatus::class,
            'membership_type' => MembershipType::class,
            'school_graduation_year' => 'integer',
            'contact_visibility' => ContactVisibility::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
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
     * @return HasMany<Achievement, $this>
     */
    public function verifiedAchievements(): HasMany
    {
        return $this->hasMany(Achievement::class, 'verified_by_admin_id');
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
