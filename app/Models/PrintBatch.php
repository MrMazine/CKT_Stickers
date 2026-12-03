<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_id',
        'batch_name',
        'labels_count',
        'pages_count',
        'output_type',
        'margin_mm',
        'ink_saver',
        'show_cut_guides',
        'items_snapshot',
    ];

    protected $casts = [
        'labels_count' => 'integer',
        'pages_count' => 'integer',
        'margin_mm' => 'integer',
        'ink_saver' => 'boolean',
        'show_cut_guides' => 'boolean',
        'items_snapshot' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
