<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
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
        ];
    }

    /**
     * Events created by this user.
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Registrations belonging to this user.
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Check whether this user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * The first administrator is the owner.
     */
    public function isOwner(): bool
    {
        return $this->isAdmin()
            && $this->id === static::where('role', 'admin')
                ->orderBy('id')
                ->value('id');
    }

    /**
     * Check whether an organizer account has been approved.
     */
    public function isApproved(): bool
    {
        return $this->account_status === 'approved';
    }

    /**
     * Get the dashboard route for this user's role.
     */
    public function homeRoute(): string
    {
        return match (true) {
            $this->role === 'admin' => 'admin.dashboard',

            $this->role === 'organizer' && $this->isApproved()
                => 'organizer.dashboard',

            $this->role === 'organizer'
                => 'organizer.pending',

            default => 'participant.dashboard',
        };
    }
}
