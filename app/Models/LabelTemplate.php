<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabelTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'name_ar',
        'name_fr',
        'title_ar',
        'title_fr',
        'default_details',
        'default_color',
        'custom_hex',
        'default_format',
        'custom_width_mm',
        'custom_height_mm',
        'language_mode',
        'classification_code',
        'retention_years',
        'final_disposition',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'retention_years' => 'integer',
        'custom_width_mm' => 'integer',
        'custom_height_mm' => 'integer',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
