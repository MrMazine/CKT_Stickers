<?php

namespace App\Http\Controllers;

use App\Models\PrintBatch;
use App\Services\StickerPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PrintBatchController extends Controller
{
    public function index(Request $request): View
    {
        $scopedDeptId = $request->user()?->scopedDepartmentId();

        $batches = PrintBatch::with(['user', 'department'])
            ->when($scopedDeptId, fn ($q) => $q->where('department_id', $scopedDeptId))
            ->latest()
            ->paginate(15);

        return view('print_batches.index', compact('batches'));
    }

    public function downloadPdf(Request $request, PrintBatch $printBatch, StickerPdfService $pdfService): Response
    {
        abort_unless($request->user()->canAccessDepartment($printBatch->department_id), 403);

        $items = $printBatch->items_snapshot ?? [];
        if (empty($items)) {
            abort(404, 'الدفعة لا تحتوي على ملصقات.');
        }

        $pdfBinary = $pdfService->renderPdfBinary($items, [
            'margin_mm' => $request->filled('margin_mm') ? $request->integer('margin_mm') : $printBatch->margin_mm,
            'ink_saver' => $request->has('ink_saver') ? $request->boolean('ink_saver') : $printBatch->ink_saver,
            'show_cut_guides' => $request->has('show_cut_guides') ? $request->boolean('show_cut_guides') : $printBatch->show_cut_guides,
        ]);

        $filename = 'CKT-Batch-' . $printBatch->id . '.pdf';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function destroy(Request $request, PrintBatch $printBatch): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($printBatch->department_id), 403);
        $printBatch->delete();
        return back()->with('success', 'تم حذف سجل دفعة الطباعة.');
    }
}
