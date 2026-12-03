<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BoxEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'archive_box_id',
        'full_name',
        'reference_no',
        'grade_or_subject',
        'entry_date',
        'notes',
        'sort_order',
    ];

    public function archiveBox(): BelongsTo
    {
        return $this->belongsTo(ArchiveBox::class);
    }
}
