<?php

namespace App\Services;

use App\Models\ArchiveBox;
use App\Models\Department;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelArchiveService
{
    /**
     * Parse uploaded Excel/CSV file for bulk sticker boxes OR single-box employee entries.
     */
    public function parseUpload(UploadedFile $file, string $mode = 'boxes', ?Department $department = null): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return [];
        }

        // Normalize header names (supports Arabic and French/English columns)
        $rawHeaders = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $rows[0]);
        $dataRows = array_slice($rows, 1);

        if ($mode === 'entries') {
            return $this->mapEntryRows($rawHeaders, $dataRows);
        }

        return $this->mapBoxRows($rawHeaders, $dataRows, $department);
    }

    protected function mapEntryRows(array $headers, array $dataRows): array
    {
        $colName = $this->findColumn($headers, ['full_name', 'name', 'nom', 'الاسم', 'الاسم الكامل', 'الموظف', 'المتقاعد'], 0);
        $colRef = $this->findColumn($headers, ['reference_no', 'ref', 'ppr', 'cin', 'رقم التأجير', 'المرجع', 'رقم البطاقة'], 1);
        $colGrade = $this->findColumn($headers, ['grade_or_subject', 'grade', 'cadre', 'الدرجة', 'الإطار', 'الموضوع'], 2);
        $colDate = $this->findColumn($headers, ['entry_date', 'date', 'التاريخ', 'تاريخ التقاعد'], 3);

        $entries = [];
        foreach ($dataRows as $row) {
            $name = trim((string) ($row[$colName] ?? ''));
            if ($name === '') {
                continue;
            }
            $entries[] = [
                'full_name' => $name,
                'reference_no' => trim((string) ($row[$colRef] ?? '')),
                'grade_or_subject' => trim((string) ($row[$colGrade] ?? '')),
                'entry_date' => trim((string) ($row[$colDate] ?? '')),
            ];
        }

        return $entries;
    }

    protected function mapBoxRows(array $headers, array $dataRows, ?Department $department): array
    {
        $colTitleAr = $this->findColumn($headers, ['title_ar', 'title', 'العنوان', 'الموضوع', 'العنوان الرئيسي'], 0);
        $colTitleFr = $this->findColumn($headers, ['title_fr', 'titre', 'titre_fr', 'العنوان بالفرنسية'], -1);
        $colYear = $this->findColumn($headers, ['year', 'annee', 'السنة', 'السنة المرجعية'], 1);
        $colBox = $this->findColumn($headers, ['box_label', 'box', 'boite', 'رقم العلبة', 'العلبة'], 2);
        $colDetails = $this->findColumn($headers, ['details', 'contenu', 'التفاصيل', 'المحتويات', 'اللائحة'], 3);
        $colCote = $this->findColumn($headers, ['cote_archive', 'cote', 'الرمز التصنيفي', 'المرجع'], -1);
        $colRoom = $this->findColumn($headers, ['room', 'salle', 'القاعة'], -1);
        $colCabinet = $this->findColumn($headers, ['cabinet', 'armoire', 'الخزانة'], -1);
        $colShelf = $this->findColumn($headers, ['shelf', 'rayon', 'etagere', 'الرف'], -1);
        $colRetention = $this->findColumn($headers, ['retention_years', 'dua', 'مدة الحفظ'], -1);
        $colDisp = $this->findColumn($headers, ['final_disposition', 'sort_final', 'المآل النهائي'], -1);
        $colFormat = $this->findColumn($headers, ['format', 'الشكل', 'القياس'], -1);
        $colColor = $this->findColumn($headers, ['color', 'couleur', 'اللون'], -1);

        $validFormats = ['spine-wide', 'spine-narrow', 'cover-a5', 'cover-full', 'custom'];
        $validColors = ['emerald', 'blue', 'red', 'amber', 'teal', 'purple', 'slate', 'black'];
        $validDisp = ['conservation', 'elimination', 'tri'];

        $boxes = [];
        $currentYear = (int) date('Y');
        foreach ($dataRows as $i => $row) {
            $titleAr = trim((string) ($row[$colTitleAr] ?? ''));
            if ($titleAr === '') {
                continue;
            }
            $year = (int) preg_replace('/\D/', '', (string) ($row[$colYear] ?? $currentYear)) ?: $currentYear;
            $boxLabel = trim((string) ($row[$colBox] ?? '')) ?: ('علبة رقم: ' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT));
            $fmt = $colFormat >= 0 ? strtolower(trim((string) ($row[$colFormat] ?? ''))) : 'spine-wide';
            if (!in_array($fmt, $validFormats, true)) {
                $fmt = 'spine-wide';
            }
            $color = $colColor >= 0 ? strtolower(trim((string) ($row[$colColor] ?? ''))) : ($department?->default_color ?? 'emerald');
            if (!in_array($color, $validColors, true)) {
                $color = $department?->default_color ?? 'emerald';
            }
            $disp = $colDisp >= 0 ? strtolower(trim((string) ($row[$colDisp] ?? ''))) : 'conservation';
            if (!in_array($disp, $validDisp, true)) {
                $disp = 'conservation';
            }

            $boxes[] = [
                'department_id' => $department?->id,
                'title_ar' => $titleAr,
                'title_fr' => $colTitleFr >= 0 ? trim((string) ($row[$colTitleFr] ?? '')) : '',
                'year' => (string) $year,
                'box_label' => $boxLabel,
                'details' => $colDetails >= 0 ? trim((string) ($row[$colDetails] ?? '')) : '',
                'cote_archive' => $colCote >= 0 ? trim((string) ($row[$colCote] ?? '')) : '',
                'room' => $colRoom >= 0 ? trim((string) ($row[$colRoom] ?? '')) : '',
                'cabinet' => $colCabinet >= 0 ? trim((string) ($row[$colCabinet] ?? '')) : '',
                'shelf' => $colShelf >= 0 ? trim((string) ($row[$colShelf] ?? '')) : '',
                'retention_years' => $colRetention >= 0 ? max(1, (int) ($row[$colRetention] ?? 10)) : 10,
                'final_disposition' => $disp,
                'format' => $fmt,
                'color' => $color,
            ];
        }

        return $boxes;
    }

    protected function findColumn(array $headers, array $candidates, int $fallback): int
    {
        foreach ($headers as $index => $header) {
            foreach ($candidates as $cand) {
                if ($header === $cand || str_contains($header, $cand)) {
                    return $index;
                }
            }
        }
        return $fallback;
    }

    /**
     * Build downloadable Excel sample template (.xlsx)
     */
    public function buildTemplateSpreadsheet(string $type = 'boxes'): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);

        if ($type === 'entries') {
            $sheet->setTitle('لائحة الموظفين');
            $headers = ['الاسم الكامل (full_name)', 'رقم التأجير/المرجع (reference_no)', 'الدرجة أو الإطار (grade_or_subject)', 'التاريخ (entry_date)'];
            $samples = [
                ['محمد بن أحمد الإدريسي', 'PPR-104521', 'متصرف من الدرجة الثانية', '31/12/2026'],
                ['فاطمة الزهراء العلوي', 'PPR-109834', 'محرر من الدرجة الأولى', '31/12/2026'],
                ['عبد القادر التادلي', 'PPR-112098', 'تقني من الدرجة الأولى', '31/12/2026'],
            ];
        } else {
            $sheet->setTitle('علب الأرشيف');
            $headers = [
                'العنوان (title_ar)',
                'السنة (year)',
                'رقم العلبة (box_label)',
                'التفاصيل (details)',
                'العنوان بالفرنسية (title_fr)',
                'الرمز التصنيفي (cote_archive)',
                'القاعة (room)',
                'الخزانة (cabinet)',
                'الرف (shelf)',
                'مدة الحفظ (retention_years)',
                'المآل النهائي (final_disposition)',
                'الشكل (format)',
                'اللون (color)',
            ];
            $samples = [
                ['الكفاءة المهنية برسم سنة 2026', 2026, 'علبة رقم: 01', 'ملفات المترشحين ومحاضر اللجان', 'Aptitude Professionnelle 2026', 'RH-01-CAP/2026', 'قاعة الأرشيف 1', 'خزانة A', 'رف 01', 30, 'conservation', 'spine-wide', 'emerald'],
                ['الترقية في الرتبة برسم سنة 2026', 2026, 'علبة رقم: 02', 'جداول الترقية وقرارات التنقيط', "Avancement d'Echelon 2026", 'RH-02-ECH/2026', 'قاعة الأرشيف 1', 'خزانة A', 'رف 02', 30, 'conservation', 'spine-wide', 'blue'],
                ['الرخص الإدارية والمرضية', 2026, 'علبة رقم: 03', 'مقررات الرخص والشواهد الطبية', 'Conges Administratifs 2026', 'RH-06-CNG/2026', 'قاعة الأرشيف 1', 'خزانة B', 'رف 01', 5, 'elimination', 'spine-narrow', 'slate'],
            ];
        }

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($samples, null, 'A2');

        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '047857']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Export Archive Boxes collection to Excel (.xlsx)
     */
    public function exportBoxesSpreadsheet($boxes): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('سجل الأرشيف الجماعي');

        $headers = [
            'كود الأرشيف',
            'الرمز التصنيفي (Cote)',
            'المصلحة',
            'السنة',
            'رقم العلبة',
            'العنوان (عربي)',
            'العنوان (فرنسي)',
            'القاعة',
            'الخزانة',
            'الرف',
            'مدة الحفظ (DUA)',
            'سنة انتهاء الحفظ',
            'المآل النهائي',
            'الحالة',
            'عدد الفهارس/الأسماء',
            'عدد الطبعات',
        ];

        $sheet->fromArray($headers, null, 'A1');

        $rowNum = 2;
        /** @var ArchiveBox $box */
        foreach ($boxes as $box) {
            $sheet->fromArray([
                $box->archive_code,
                $box->cote_archive,
                $box->department?->name_ar,
                $box->year,
                $box->box_label,
                $box->title_ar,
                $box->title_fr,
                $box->room,
                $box->cabinet,
                $box->shelf,
                $box->retention_years,
                $box->retention_until_year,
                $box->dispositionLabelAr(),
                $box->statusLabelAr(),
                $box->entries_count ?? $box->entries()->count(),
                $box->print_count,
            ], null, 'A' . $rowNum++);
        }

        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    public function toTempFile(Spreadsheet $spreadsheet): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'ckt_xlsx_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpPath);
        return $tmpPath;
    }
}
