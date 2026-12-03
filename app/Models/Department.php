<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name_ar',
        'name_fr',
        'header_ar',
        'header_fr',
        'default_color',
        'logo_path',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected $appends = ['logo_url'];

    public function templates(): HasMany
    {
        return $this->hasMany(LabelTemplate::class);
    }

    public function archiveBoxes(): HasMany
    {
        return $this->hasMany(ArchiveBox::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo_path) {
            return null;
        }
        return asset('storage/' . ltrim($this->logo_path, '/'));
    }
}
