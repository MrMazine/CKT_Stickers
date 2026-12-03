<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoxMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'archive_box_id',
        'recorded_by',
        'borrower_name',
        'borrower_service',
        'purpose',
        'checked_out_at',
        'due_at',
        'returned_at',
        'return_notes',
    ];

    protected $casts = [
        'checked_out_at' => 'datetime',
        'due_at' => 'date',
        'returned_at' => 'datetime',
    ];

    public function archiveBox(): BelongsTo
    {
        return $this->belongsTo(ArchiveBox::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function isOverdue(): bool
    {
        return is_null($this->returned_at) && $this->due_at && $this->due_at->isPast();
    }
}
