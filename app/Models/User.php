<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_FACULTY = 'faculty';
    public const ROLE_LAB_INCHARGE = 'lab_incharge';
    public const ROLE_ADMIN = 'admin';
    public const ROLES = [self::ROLE_FACULTY, self::ROLE_LAB_INCHARGE, self::ROLE_ADMIN];

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isFaculty(): bool
    {
        return $this->role === self::ROLE_FACULTY;
    }

    public function isLabInCharge(): bool
    {
        return $this->role === self::ROLE_LAB_INCHARGE;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_FACULTY => 'Faculty / Club Adviser',
            self::ROLE_LAB_INCHARGE => 'Lab / AVR In-Charge',
            self::ROLE_ADMIN => 'Admin',
            default => (string) $this->role,
        };
    }
}
