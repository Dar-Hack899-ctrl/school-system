<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    // الأدوار المتاحة في النظام
    public const ROLE_ADMIN = 'admin';     // مدير النظام
    public const ROLE_STAFF = 'staff';     // الإدارة
    public const ROLE_TEACHER = 'teacher'; // معلم
    public const ROLE_STUDENT = 'student'; // طالب
    public const ROLE_PARENT = 'parent';   // ولي أمر

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'avatar', 'is_active',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function teacher()
    {
        return $this->hasOne(Teacher::class);
    }

    public function student()
    {
        return $this->hasOne(Student::class);
    }

    public function guardianProfile()
    {
        return $this->hasOne(Guardian::class);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }
}
