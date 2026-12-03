<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isArchivist(): bool
    {
        return in_array($this->role, ['admin', 'archivist'], true);
    }

    /**
     * Service agents are strictly scoped to their own department's office archive.
     * Admins & central archivists can access all departments.
     */
    public function scopedDepartmentId(): ?int
    {
        if ($this->role === 'agent' && $this->department_id) {
            return (int) $this->department_id;
        }
        return null;
    }

    public function canAccessDepartment(?int $departmentId): bool
    {
        $scoped = $this->scopedDepartmentId();
        return $scoped === null || $scoped === (int) $departmentId;
    }

    public function roleLabelAr(): string
    {
        return match ($this->role) {
            'admin' => 'مدير النظام',
            'archivist' => 'قيم على الأرشيف',
            default => 'موظف مصلحة',
        };
    }
}
