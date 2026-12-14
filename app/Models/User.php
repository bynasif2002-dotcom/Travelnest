<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    private const ADMIN_ROLE_MAP = [
        'admin' => 'Admin',
        'super_admin' => 'Super Admin',
        'operations' => 'Operations',
        'finance' => 'Finance',
        'content_editor' => 'Content Editor',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_admin',
        'status',
        'provider',
        'provider_id',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isFullAdmin(): bool
    {
        return $this->isSuperAdmin()
            || $this->hasRole('Admin')
            || $this->role === 'admin'
            || $this->is_admin;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin'
            || $this->hasRole('Super Admin');
    }

    public function isCustomer(): bool
    {
        return in_array($this->role, ['customer', 'user'], true)
            && !$this->isAdminPanelUser();
    }

    public function isAdminPanelUser(): bool
    {
        return $this->isFullAdmin()
            || isset(self::ADMIN_ROLE_MAP[$this->role])
            || $this->hasAnyRole(array_values(array_diff(self::ADMIN_ROLE_MAP, ['Admin'])));
    }

    public function hasAdminPermission(string $permission): bool
    {
        return $this->isFullAdmin() || $this->can($permission);
    }
}
