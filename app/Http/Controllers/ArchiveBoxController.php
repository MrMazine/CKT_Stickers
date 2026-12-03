<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use App\Models\BoxEntry;
use App\Models\Department;
use App\Services\ExcelArchiveService;
use App\Services\StickerPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArchiveBoxController extends Controller
{
    public function index(Request $request): View
    {
        $scopedDeptId = $request->user()?->scopedDepartmentId();

        $query = $this->buildFilteredQuery($request);
        $boxes = $query->with(['department', 'activeMovement'])
            ->withCount('entries')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $departments = $scopedDeptId
            ? Department::where('id', $scopedDeptId)->get()
            : Department::orderBy('name_ar')->get();

        $baseForFilters = ArchiveBox::query()->when($scopedDeptId, fn ($q) => $q->where('department_id', $scopedDeptId));
        $years = (clone $baseForFilters)->select('year')->distinct()->orderByDesc('year')->pluck('year');
        $rooms = (clone $baseForFilters)->whereNotNull('room')->where('room', '!=', '')->distinct()->orderBy('room')->pluck('room');

        return view('archives.index', compact('boxes', 'departments', 'years', 'rooms', 'scopedDeptId'));
    }

    public function show(Request $request, ArchiveBox $archive): View
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403, 'هذا الملف تابع لمصلحة أخرى.');

        $archive->load(['department', 'template', 'creator', 'entries', 'movements.recorder']);
        $qrSvg = QrCode::format('svg')->size(150)->margin(1)->generate($archive->scan_url);

        return view('archives.show', compact('archive', 'qrSvg'));
    }

    public function edit(Request $request, ArchiveBox $archive): View
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403, 'هذا الملف تابع لمصلحة أخرى.');

        $scopedDeptId = $request->user()->scopedDepartmentId();
        $departments = $scopedDeptId
            ? Department::where('id', $scopedDeptId)->get()
            : Department::where('is_active', true)->orderBy('id')->get();

        return view('archives.edit', compact('archive', 'departments'));
    }

    public function update(Request $request, ArchiveBox $archive): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403, 'هذا الملف تابع لمصلحة أخرى.');

        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'cote_archive' => ['nullable', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1950', 'max:2100'],
            'box_label' => ['required', 'string', 'max:80'],
            'title_ar' => ['required', 'string', 'max:255'],
            'title_fr' => ['nullable', 'string', 'max:255'],
            'details' => ['nullable', 'string'],
            'language_mode' => ['required', 'in:ar,fr,bi'],
            'room' => ['nullable', 'string', 'max:60'],
            'cabinet' => ['nullable', 'string', 'max:60'],
            'shelf' => ['nullable', 'string', 'max:60'],
            'retention_years' => ['required', 'integer', 'min:1', 'max:200'],
            'final_disposition' => ['required', 'in:conservation,elimination,tri'],
            'status' => ['required', 'in:active,archived,lent,destroyed'],
            'format' => ['required', 'in:spine-wide,spine-narrow,cover-a5,cover-full,custom'],
            'color' => ['required', 'string', 'max:30'],
        ]);

        if ($scopedDeptId = $request->user()->scopedDepartmentId()) {
            $validated['department_id'] = $scopedDeptId;
        }

        $archive->update($validated);

        return redirect()->route('archives.show', $archive)
            ->with('success', 'تم تحديث بيانات علبة الأرشيف بنجاح.');
    }

    public function destroy(Request $request, ArchiveBox $archive): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403);
        $code = $archive->archive_code;
        $archive->delete();

        return redirect()->route('archives.index')
            ->with('success', "تم حذف العلبة ({$code}) من سجل الأرشيف.");
    }

    public function storeEntry(Request $request, ArchiveBox $archive): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:190'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'grade_or_subject' => ['nullable', 'string', 'max:190'],
            'entry_date' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]);

        $nextOrder = ((int) $archive->entries()->max('sort_order')) + 1;
        $archive->entries()->create(array_merge($validated, ['sort_order' => $nextOrder]));

        return back()->with('success', 'تمت إضافة العنصر/الموظف إلى فهرس العلبة.');
    }

    public function destroyEntry(Request $request, ArchiveBox $archive, BoxEntry $entry): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403);
        abort_unless($entry->archive_box_id === $archive->id, 404);
        $entry->delete();

        return back()->with('success', 'تم حذف العنصر من فهرس العلبة.');
    }

    public function downloadPdf(Request $request, ArchiveBox $archive, StickerPdfService $pdfService): Response
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403);

        $archive->load('department');
        $archive->increment('print_count');
        $archive->update(['last_printed_at' => now()]);

        $pdf = $pdfService->renderPdfBinary([$archive->toStickerPayload()], [
            'margin_mm' => $request->integer('margin_mm', 8),
            'ink_saver' => $request->boolean('ink_saver'),
            'show_cut_guides' => $request->boolean('show_cut_guides', true),
        ]);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $archive->archive_code . '.pdf"',
        ]);
    }

    public function exportExcel(Request $request, ExcelArchiveService $excelService): BinaryFileResponse
    {
        $boxes = $this->buildFilteredQuery($request)
            ->with('department')
            ->withCount('entries')
            ->latest()
            ->get();

        $spreadsheet = $excelService->exportBoxesSpreadsheet($boxes);
        $path = $excelService->toTempFile($spreadsheet);

        return response()->download($path, 'CKT_Registre_Archives_' . now()->format('Ymd') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    protected function buildFilteredQuery(Request $request)
    {
        $query = ArchiveBox::query();
        $scopedDeptId = $request->user()?->scopedDepartmentId();

        if ($scopedDeptId) {
            $query->where('department_id', $scopedDeptId);
        } elseif ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('archive_code', 'like', "%{$q}%")
                    ->orWhere('cote_archive', 'like', "%{$q}%")
                    ->orWhere('title_ar', 'like', "%{$q}%")
                    ->orWhere('title_fr', 'like', "%{$q}%")
                    ->orWhere('box_label', 'like', "%{$q}%")
                    ->orWhere('details', 'like', "%{$q}%")
                    ->orWhere('room', 'like', "%{$q}%")
                    ->orWhere('cabinet', 'like', "%{$q}%")
                    ->orWhereHas('entries', function ($e) use ($q) {
                        $e->where('full_name', 'like', "%{$q}%")
                            ->orWhere('reference_no', 'like', "%{$q}%")
                            ->orWhere('grade_or_subject', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('year')) {
            $query->where('year', $request->integer('year'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('disposition')) {
            $query->where('final_disposition', $request->string('disposition')->toString());
        }
        if ($request->filled('room')) {
            $query->where('room', $request->string('room')->toString());
        }
        if ($request->filled('cabinet')) {
            $query->where('cabinet', $request->string('cabinet')->toString());
        }

        return $query;
    }
}
