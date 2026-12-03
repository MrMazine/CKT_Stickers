<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ArchiveBox extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_id',
        'template_id',
        'created_by',
        'archive_code',
        'qr_token',
        'cote_archive',
        'year',
        'box_number',
        'box_label',
        'title_ar',
        'title_fr',
        'details',
        'language_mode',
        'room',
        'cabinet',
        'shelf',
        'retention_years',
        'retention_until_year',
        'final_disposition',
        'status',
        'format',
        'custom_width_mm',
        'custom_height_mm',
        'color',
        'custom_hex',
        'details_cols',
        'show_logo',
        'logo_size',
        'logo_position',
        'show_department',
        'show_qr',
        'style_theme',
        'print_count',
        'last_printed_at',
    ];

    protected $casts = [
        'year' => 'integer',
        'box_number' => 'integer',
        'retention_years' => 'integer',
        'retention_until_year' => 'integer',
        'custom_width_mm' => 'integer',
        'custom_height_mm' => 'integer',
        'show_logo' => 'boolean',
        'show_department' => 'boolean',
        'show_qr' => 'boolean',
        'print_count' => 'integer',
        'last_printed_at' => 'datetime',
    ];

    protected $appends = ['scan_url', 'location_summary'];

    protected static function booted(): void
    {
        static::creating(function (ArchiveBox $box) {
            if (empty($box->qr_token)) {
                $box->qr_token = Str::lower(Str::random(24));
            }
            if (empty($box->retention_until_year) && $box->year && $box->retention_years) {
                $box->retention_until_year = (int) $box->year + (int) $box->retention_years;
            }
        });

        static::updating(function (ArchiveBox $box) {
            if ($box->isDirty(['year', 'retention_years'])) {
                $box->retention_until_year = (int) $box->year + (int) $box->retention_years;
            }
        });
    }

    public static function nextBoxNumber(int $departmentId, int $year): int
    {
        $max = static::where('department_id', $departmentId)
            ->where('year', $year)
            ->max('box_number');

        return ((int) $max) + 1;
    }

    public static function generateArchiveCode(Department $department, int $year, int $boxNumber): string
    {
        $base = sprintf('CKT-%s-%d-%04d', strtoupper($department->code), $year, $boxNumber);
        $code = $base;
        $suffix = 1;
        while (static::where('archive_code', $code)->exists()) {
            $code = $base . '-' . $suffix++;
        }
        return $code;
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LabelTemplate::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(BoxEntry::class)->orderBy('sort_order')->orderBy('id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(BoxMovement::class)->latest('checked_out_at');
    }

    public function activeMovement(): HasOne
    {
        return $this->hasOne(BoxMovement::class)->whereNull('returned_at')->latestOfMany('checked_out_at');
    }

    public function getScanUrlAttribute(): string
    {
        return url('/scan/' . $this->qr_token);
    }

    public function getLocationSummaryAttribute(): string
    {
        $parts = array_filter([$this->room, $this->cabinet, $this->shelf]);
        return count($parts) ? implode(' ← ', $parts) : 'غير محدد';
    }

    public function statusLabelAr(): string
    {
        return match ($this->status) {
            'active' => 'نشط',
            'archived' => 'محفوظ بالأرشيف',
            'lent' => 'معار',
            'destroyed' => 'متلف قانونياً',
            default => $this->status,
        };
    }

    public function dispositionLabelAr(): string
    {
        return match ($this->final_disposition) {
            'conservation' => 'حفظ دائم',
            'elimination' => 'إتلاف قانوني',
            'tri' => 'فرز وانتقاء',
            default => $this->final_disposition,
        };
    }

    public function dispositionLabelFr(): string
    {
        return match ($this->final_disposition) {
            'conservation' => 'Conservation définitive',
            'elimination' => 'Élimination',
            'tri' => 'Tri sélectif',
            default => $this->final_disposition,
        };
    }

    /**
     * Convert box into normalized payload for Designer / Queue / PDF renderer
     */
    public function toStickerPayload(): array
    {
        $dept = $this->department;
        return [
            'box_id' => $this->id,
            'archive_code' => $this->archive_code,
            'qr_token' => $this->qr_token,
            'scan_url' => $this->scan_url,
            'cote_archive' => $this->cote_archive,
            'department_id' => $this->department_id,
            'header_ar' => $dept?->header_ar ?? "المملكة المغربية\nوزارة الداخلية\nعمالة إقليم بني ملال\nجماعة قصبة تادلة",
            'header_fr' => $dept?->header_fr ?? "Royaume du Maroc\nMinistère de l'Intérieur\nProvince de Béni Mellal\nCommune de Kasba Tadla",
            'department_ar' => $dept?->name_ar ?? 'مصلحة الموارد البشرية',
            'department_fr' => $dept?->name_fr ?? 'Service des Ressources Humaines',
            'department_code' => $dept?->code ?? 'RH',
            'logo_url' => $dept?->logo_url,
            'title_ar' => $this->title_ar,
            'title_fr' => $this->title_fr,
            'year' => (string) $this->year,
            'box_label' => $this->box_label,
            'box_number' => $this->box_number,
            'details' => $this->details ?? '',
            'details_cols' => $this->details_cols ?? 'auto',
            'language_mode' => $this->language_mode ?? 'ar',
            'room' => $this->room,
            'cabinet' => $this->cabinet,
            'shelf' => $this->shelf,
            'retention_years' => $this->retention_years,
            'retention_until_year' => $this->retention_until_year,
            'final_disposition' => $this->final_disposition,
            'color' => $this->color ?? 'emerald',
            'custom_hex' => $this->custom_hex ?? '#0f766e',
            'format' => $this->format ?? 'spine-wide',
            'custom_width_mm' => $this->custom_width_mm ?? 90,
            'custom_height_mm' => $this->custom_height_mm ?? 130,
            'show_logo' => (bool) $this->show_logo,
            'logo_size' => $this->logo_size ?? 'md',
            'logo_position' => $this->logo_position ?? 'top',
            'show_department' => (bool) $this->show_department,
            'show_qr' => (bool) $this->show_qr,
            'style_theme' => $this->style_theme ?? 'classic',
        ];
    }
}
