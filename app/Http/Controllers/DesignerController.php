<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use App\Models\BoxEntry;
use App\Models\Department;
use App\Models\LabelTemplate;
use App\Models\PrintBatch;
use App\Services\BoxEntryParser;
use App\Services\ExcelArchiveService;
use App\Services\StickerPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DesignerController extends Controller
{
    public function index(Request $request): View
    {
        $scopedDeptId = $request->user()?->scopedDepartmentId();

        $departments = $scopedDeptId
            ? Department::where('id', $scopedDeptId)->get()
            : Department::where('is_active', true)->orderBy('id')->get();

        $templates = LabelTemplate::with('department')
            ->when($scopedDeptId, fn ($q) => $q->where('department_id', $scopedDeptId))
            ->orderBy('department_id')
            ->orderBy('id')
            ->get();

        $preloadQueue = [];
        $preloadBox = null;

        if ($request->filled('box_id')) {
            $box = ArchiveBox::with('department')->find($request->integer('box_id'));
            if ($box && $request->user()->canAccessDepartment($box->department_id)) {
                $preloadBox = $box->toStickerPayload();
            }
        }

        if ($request->filled('batch_id')) {
            $batch = PrintBatch::find($request->integer('batch_id'));
            if ($batch && is_array($batch->items_snapshot) && $request->user()->canAccessDepartment($batch->department_id)) {
                $preloadQueue = $batch->items_snapshot;
            }
        }

        $defaultDepartmentId = $scopedDeptId
            ?: ($request->user()?->department_id ?: ($departments->first()?->id));

        return view('designer.index', compact(
            'departments',
            'templates',
            'preloadBox',
            'preloadQueue',
            'defaultDepartmentId',
            'scopedDeptId'
        ));
    }

    public function nextNumber(Request $request): JsonResponse
    {
        $deptId = $request->user()->scopedDepartmentId() ?: $request->integer('department_id');
        $department = Department::findOrFail($deptId);
        $year = max(1950, min(2100, $request->integer('year', (int) date('Y'))));
        $nextNum = ArchiveBox::nextBoxNumber($department->id, $year);
        $archiveCode = ArchiveBox::generateArchiveCode($department, $year, $nextNum);

        return response()->json([
            'next_box_number' => $nextNum,
            'box_label' => 'علبة رقم: ' . str_pad((string) $nextNum, 2, '0', STR_PAD_LEFT),
            'archive_code' => $archiveCode,
        ]);
    }

    /**
     * Register queued sticker(s) into MySQL (archive_boxes + box_entries + print_batches)
     * and return updated payloads containing permanent archive_code and QR scan_url.
     */
    public function commitBatch(Request $request, BoxEntryParser $parser, StickerPdfService $pdfService): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.box_id' => ['nullable', 'integer', 'exists:archive_boxes,id'],
            'items.*.department_id' => ['required', 'integer', 'exists:departments,id'],
            'items.*.template_id' => ['nullable', 'integer', 'exists:label_templates,id'],
            'items.*.title_ar' => ['required', 'string', 'max:255'],
            'items.*.title_fr' => ['nullable', 'string', 'max:255'],
            'items.*.year' => ['required', 'integer', 'min:1950', 'max:2100'],
            'items.*.box_label' => ['nullable', 'string', 'max:80'],
            'items.*.details' => ['nullable', 'string'],
            'items.*.cote_archive' => ['nullable', 'string', 'max:80'],
            'items.*.room' => ['nullable', 'string', 'max:60'],
            'items.*.cabinet' => ['nullable', 'string', 'max:60'],
            'items.*.shelf' => ['nullable', 'string', 'max:60'],
            'items.*.retention_years' => ['nullable', 'integer', 'min:1', 'max:200'],
            'items.*.final_disposition' => ['nullable', 'in:conservation,elimination,tri'],
            'items.*.language_mode' => ['nullable', 'in:ar,fr,bi'],
            'items.*.format' => ['required', 'in:spine-wide,spine-narrow,cover-a5,cover-full,custom'],
            'items.*.custom_width_mm' => ['nullable', 'integer', 'min:25', 'max:200'],
            'items.*.custom_height_mm' => ['nullable', 'integer', 'min:25', 'max:285'],
            'items.*.color' => ['nullable', 'string', 'max:30'],
            'items.*.custom_hex' => ['nullable', 'string', 'max:12'],
            'items.*.details_cols' => ['nullable', 'in:auto,1,2'],
            'items.*.show_logo' => ['nullable', 'boolean'],
            'items.*.logo_size' => ['nullable', 'in:sm,md,lg'],
            'items.*.logo_position' => ['nullable', 'in:top,side'],
            'items.*.show_department' => ['nullable', 'boolean'],
            'items.*.show_qr' => ['nullable', 'boolean'],
            'items.*.style_theme' => ['nullable', 'in:classic,modern,bw'],
            'items.*.entries' => ['nullable', 'array'],
            'batch_name' => ['nullable', 'string', 'max:180'],
            'output_type' => ['nullable', 'in:print,pdf'],
            'margin_mm' => ['nullable', 'integer', 'min:4', 'max:15'],
            'ink_saver' => ['nullable', 'boolean'],
            'show_cut_guides' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $userId = $user?->id;
        $scopedDeptId = $user?->scopedDepartmentId();
        $marginMm = (int) ($validated['margin_mm'] ?? 8);
        $savedPayloads = [];

        $batch = DB::transaction(function () use ($validated, $userId, $scopedDeptId, $marginMm, $parser, $pdfService, &$savedPayloads) {
            $firstDeptId = null;

            foreach ($validated['items'] as $raw) {
                $targetDeptId = $scopedDeptId ?: $raw['department_id'];
                $dept = Department::findOrFail($targetDeptId);
                $firstDeptId ??= $dept->id;
                $year = (int) $raw['year'];

                if (!empty($raw['box_id'])) {
                    $box = ArchiveBox::findOrFail($raw['box_id']);
                    if ($scopedDeptId && (int) $box->department_id !== $scopedDeptId) {
                        abort(403, 'لا يمكنك تعديل ملفات مصلحة أخرى.');
                    }
                    $box->fill([
                        'department_id' => $dept->id,
                        'template_id' => $raw['template_id'] ?? $box->template_id,
                        'cote_archive' => $raw['cote_archive'] ?? $box->cote_archive,
                        'year' => $year,
                        'box_label' => $raw['box_label'] ?: $box->box_label,
                        'title_ar' => $raw['title_ar'],
                        'title_fr' => $raw['title_fr'] ?? null,
                        'details' => $raw['details'] ?? null,
                        'language_mode' => $raw['language_mode'] ?? 'ar',
                        'room' => $raw['room'] ?? null,
                        'cabinet' => $raw['cabinet'] ?? null,
                        'shelf' => $raw['shelf'] ?? null,
                        'retention_years' => (int) ($raw['retention_years'] ?? 10),
                        'final_disposition' => $raw['final_disposition'] ?? 'conservation',
                        'format' => $raw['format'],
                        'custom_width_mm' => $raw['custom_width_mm'] ?? null,
                        'custom_height_mm' => $raw['custom_height_mm'] ?? null,
                        'color' => $raw['color'] ?? 'emerald',
                        'custom_hex' => $raw['custom_hex'] ?? null,
                        'details_cols' => $raw['details_cols'] ?? 'auto',
                        'show_logo' => (bool) ($raw['show_logo'] ?? true),
                        'logo_size' => $raw['logo_size'] ?? 'md',
                        'logo_position' => $raw['logo_position'] ?? 'top',
                        'show_department' => (bool) ($raw['show_department'] ?? true),
                        'show_qr' => (bool) ($raw['show_qr'] ?? true),
                        'style_theme' => $raw['style_theme'] ?? 'classic',
                    ]);
                    $box->print_count = $box->print_count + 1;
                    $box->last_printed_at = now();
                    $box->save();
                } else {
                    $boxNumber = ArchiveBox::nextBoxNumber($dept->id, $year);
                    $archiveCode = ArchiveBox::generateArchiveCode($dept, $year, $boxNumber);
                    $boxLabel = !empty($raw['box_label'])
                        ? $raw['box_label']
                        : ('علبة رقم: ' . str_pad((string) $boxNumber, 2, '0', STR_PAD_LEFT));

                    $box = ArchiveBox::create([
                        'department_id' => $dept->id,
                        'template_id' => $raw['template_id'] ?? null,
                        'created_by' => $userId,
                        'archive_code' => $archiveCode,
                        'cote_archive' => $raw['cote_archive'] ?? ($dept->code . '-' . $year . '-' . str_pad((string) $boxNumber, 2, '0', STR_PAD_LEFT)),
                        'year' => $year,
                        'box_number' => $boxNumber,
                        'box_label' => $boxLabel,
                        'title_ar' => $raw['title_ar'],
                        'title_fr' => $raw['title_fr'] ?? null,
                        'details' => $raw['details'] ?? null,
                        'language_mode' => $raw['language_mode'] ?? 'ar',
                        'room' => $raw['room'] ?? null,
                        'cabinet' => $raw['cabinet'] ?? null,
                        'shelf' => $raw['shelf'] ?? null,
                        'retention_years' => (int) ($raw['retention_years'] ?? 10),
                        'final_disposition' => $raw['final_disposition'] ?? 'conservation',
                        'status' => 'archived',
                        'format' => $raw['format'],
                        'custom_width_mm' => $raw['custom_width_mm'] ?? null,
                        'custom_height_mm' => $raw['custom_height_mm'] ?? null,
                        'color' => $raw['color'] ?? 'emerald',
                        'custom_hex' => $raw['custom_hex'] ?? null,
                        'details_cols' => $raw['details_cols'] ?? 'auto',
                        'show_logo' => (bool) ($raw['show_logo'] ?? true),
                        'logo_size' => $raw['logo_size'] ?? 'md',
                        'logo_position' => $raw['logo_position'] ?? 'top',
                        'show_department' => (bool) ($raw['show_department'] ?? true),
                        'show_qr' => (bool) ($raw['show_qr'] ?? true),
                        'style_theme' => $raw['style_theme'] ?? 'classic',
                        'print_count' => 1,
                        'last_printed_at' => now(),
                    ]);
                }

                // Sync indexed entries (explicitly uploaded entries OR auto-parsed from details list)
                $entriesData = !empty($raw['entries'])
                    ? $raw['entries']
                    : $parser->parseFromDetails($box->details);

                if (!empty($entriesData) && $box->entries()->count() === 0) {
                    foreach ($entriesData as $idx => $entry) {
                        if (empty($entry['full_name'])) {
                            continue;
                        }
                        BoxEntry::create([
                            'archive_box_id' => $box->id,
                            'full_name' => $entry['full_name'],
                            'reference_no' => $entry['reference_no'] ?? null,
                            'grade_or_subject' => $entry['grade_or_subject'] ?? null,
                            'entry_date' => $entry['entry_date'] ?? null,
                            'sort_order' => $entry['sort_order'] ?? ($idx + 1),
                        ]);
                    }
                }

                $box->load('department');
                $savedPayloads[] = $box->toStickerPayload();
            }

            $pagesCount = count($pdfService->paginateItems($savedPayloads, $marginMm));

            $batchName = $validated['batch_name']
                ?: ('دفعة طباعة ' . now()->format('Y-m-d H:i') . ' (' . count($savedPayloads) . ' ملصقات)');

            return PrintBatch::create([
                'user_id' => $userId,
                'department_id' => $firstDeptId,
                'batch_name' => $batchName,
                'labels_count' => count($savedPayloads),
                'pages_count' => $pagesCount,
                'output_type' => $validated['output_type'] ?? 'print',
                'margin_mm' => $marginMm,
                'ink_saver' => (bool) ($validated['ink_saver'] ?? false),
                'show_cut_guides' => (bool) ($validated['show_cut_guides'] ?? true),
                'items_snapshot' => $savedPayloads,
            ]);
        });

        return response()->json([
            'message' => 'تم تسجيل ' . count($savedPayloads) . ' ملصق(ات) في قاعدة بيانات الأرشيف بنجاح.',
            'batch_id' => $batch->id,
            'pdf_url' => route('print-batches.pdf', $batch),
            'items' => $savedPayloads,
        ]);
    }

    /**
     * Generate exact-mm vector Arabic PDF on demand from current designer queue or JSON payload.
     */
    public function exportPdf(Request $request, StickerPdfService $pdfService): Response
    {
        $itemsRaw = $request->input('items_json');
        $items = is_string($itemsRaw) ? json_decode($itemsRaw, true) : $request->input('items', []);

        if (empty($items) || !is_array($items)) {
            abort(422, 'لا توجد ملصقات لتوليد ملف PDF.');
        }

        $pdfBinary = $pdfService->renderPdfBinary($items, [
            'margin_mm' => $request->integer('margin_mm', 8),
            'ink_saver' => $request->boolean('ink_saver'),
            'show_cut_guides' => $request->boolean('show_cut_guides', true),
        ]);

        $filename = 'CKT-Stickers-' . now()->format('Ymd-His') . '.pdf';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Excel / CSV Bulk Mail-Merge Import for Designer Queue
     */
    public function importExcel(Request $request, ExcelArchiveService $excelService): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
            'mode' => ['required', 'in:boxes,entries'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $deptId = $request->user()?->scopedDepartmentId()
            ?: ($request->filled('department_id') ? $request->integer('department_id') : null);
        $department = $deptId ? Department::find($deptId) : Department::first();

        $mode = $request->string('mode')->toString();
        $rows = $excelService->parseUpload($request->file('file'), $mode, $department);

        if (empty($rows)) {
            return response()->json([
                'message' => 'الملف فارغ أو لم يتم التعرف على الأعمدة. يرجى استخدام نموذج Excel المتاح.',
                'rows' => [],
            ], 422);
        }

        if ($mode === 'entries') {
            $lines = [];
            foreach ($rows as $idx => $entry) {
                $num = $idx + 1;
                $line = "{$num}. {$entry['full_name']}";
                if (!empty($entry['reference_no'])) {
                    $line .= " [{$entry['reference_no']}]";
                }
                if (!empty($entry['grade_or_subject'])) {
                    $line .= " - {$entry['grade_or_subject']}";
                }
                if (!empty($entry['entry_date'])) {
                    $line .= " ({$entry['entry_date']})";
                }
                $lines[] = $line;
            }

            return response()->json([
                'mode' => 'entries',
                'count' => count($rows),
                'entries' => $rows,
                'formatted_details' => implode("\n", $lines),
            ]);
        }

        return response()->json([
            'mode' => 'boxes',
            'count' => count($rows),
            'boxes' => $rows,
        ]);
    }

    public function downloadExcelTemplate(string $type, ExcelArchiveService $excelService): BinaryFileResponse
    {
        $type = in_array($type, ['boxes', 'entries'], true) ? $type : 'boxes';
        $spreadsheet = $excelService->buildTemplateSpreadsheet($type);
        $path = $excelService->toTempFile($spreadsheet);
        $name = $type === 'entries' ? 'CKT_Modele_Liste_Employes.xlsx' : 'CKT_Modele_Boites_Archive.xlsx';

        return response()->download($path, $name)->deleteFileAfterSend(true);
    }
}
