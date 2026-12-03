<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use App\Models\BoxMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MovementController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->string('filter', 'active')->toString();
        $scopedDeptId = $request->user()?->scopedDepartmentId();

        $baseQuery = BoxMovement::query()->when($scopedDeptId, function ($q) use ($scopedDeptId) {
            $q->whereHas('archiveBox', fn ($b) => $b->where('department_id', $scopedDeptId));
        });

        $query = (clone $baseQuery)->with(['archiveBox.department', 'recorder']);

        if ($filter === 'active') {
            $query->whereNull('returned_at')->orderBy('due_at');
        } elseif ($filter === 'overdue') {
            $query->whereNull('returned_at')
                ->whereNotNull('due_at')
                ->whereDate('due_at', '<', today())
                ->orderBy('due_at');
        } elseif ($filter === 'returned') {
            $query->whereNotNull('returned_at')->latest('returned_at');
        } else {
            $query->latest('checked_out_at');
        }

        $movements = $query->paginate(20)->withQueryString();
        $availableBoxes = ArchiveBox::with('department')
            ->when($scopedDeptId, fn ($q) => $q->where('department_id', $scopedDeptId))
            ->whereIn('status', ['active', 'archived'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $counts = [
            'active' => (clone $baseQuery)->whereNull('returned_at')->count(),
            'overdue' => (clone $baseQuery)->whereNull('returned_at')->whereNotNull('due_at')->whereDate('due_at', '<', today())->count(),
            'returned' => (clone $baseQuery)->whereNotNull('returned_at')->count(),
            'all' => (clone $baseQuery)->count(),
        ];

        return view('movements.index', compact('movements', 'availableBoxes', 'filter', 'counts'));
    }

    public function checkout(Request $request, ArchiveBox $archive): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($archive->department_id), 403);

        if ($archive->activeMovement()->exists()) {
            return back()->with('error', 'هذه العلبة معارة حالياً ولم يتم إرجاعها بعد.');
        }

        $validated = $request->validate([
            'borrower_name' => ['required', 'string', 'max:180'],
            'borrower_service' => ['nullable', 'string', 'max:180'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'due_at' => ['nullable', 'date'],
        ]);

        $archive->movements()->create([
            'recorded_by' => $request->user()?->id,
            'borrower_name' => $validated['borrower_name'],
            'borrower_service' => $validated['borrower_service'] ?? null,
            'purpose' => $validated['purpose'] ?? null,
            'checked_out_at' => now(),
            'due_at' => $validated['due_at'] ?? now()->addDays(7)->toDateString(),
        ]);

        $archive->update(['status' => 'lent']);

        return back()->with('success', "تم تسجيل إعارة العلبة ({$archive->archive_code}) بنجاح.");
    }

    public function quickCheckout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'archive_box_id' => ['required', 'exists:archive_boxes,id'],
            'borrower_name' => ['required', 'string', 'max:180'],
            'borrower_service' => ['nullable', 'string', 'max:180'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'due_at' => ['nullable', 'date'],
        ]);

        $archive = ArchiveBox::findOrFail($validated['archive_box_id']);
        return $this->checkout($request, $archive);
    }

    public function returnBox(Request $request, BoxMovement $movement): RedirectResponse
    {
        $movement->load('archiveBox');
        abort_unless($request->user()->canAccessDepartment($movement->archiveBox?->department_id), 403);

        if ($movement->returned_at) {
            return back()->with('error', 'تم تسجيل إرجاع هذه العلبة مسبقاً.');
        }

        $validated = $request->validate([
            'return_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $movement->update([
            'returned_at' => now(),
            'return_notes' => $validated['return_notes'] ?? null,
        ]);

        $movement->archiveBox?->update(['status' => 'archived']);

        return back()->with('success', 'تم تسجيل إرجاع العلبة إلى المكتب بنجاح.');
    }
}
