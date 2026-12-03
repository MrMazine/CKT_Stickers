<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use App\Models\BoxEntry;
use App\Models\BoxMovement;
use App\Models\Department;
use App\Models\PrintBatch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopedDeptId = $user?->scopedDepartmentId();
        $activeDeptId = $scopedDeptId ?: ($request->filled('department_id') ? $request->integer('department_id') : null);
        $activeDepartment = $activeDeptId ? Department::find($activeDeptId) : null;
        $currentYear = (int) date('Y');

        $boxQuery = ArchiveBox::query()->when($activeDeptId, fn ($q) => $q->where('department_id', $activeDeptId));
        $movementQuery = BoxMovement::query()->when($activeDeptId, fn ($q) => $q->whereHas('archiveBox', fn ($b) => $b->where('department_id', $activeDeptId)));
        $entryQuery = BoxEntry::query()->when($activeDeptId, fn ($q) => $q->whereHas('archiveBox', fn ($b) => $b->where('department_id', $activeDeptId)));
        $batchQuery = PrintBatch::query()->when($activeDeptId, fn ($q) => $q->where('department_id', $activeDeptId));

        $stats = [
            'total_boxes' => (clone $boxQuery)->count(),
            'total_entries' => (clone $entryQuery)->count(),
            'active_loans' => (clone $movementQuery)->whereNull('returned_at')->count(),
            'overdue_loans' => (clone $movementQuery)->whereNull('returned_at')->whereNotNull('due_at')->whereDate('due_at', '<', today())->count(),
            'departments_count' => $activeDeptId ? 1 : Department::where('is_active', true)->count(),
            'due_for_review' => (clone $boxQuery)
                ->where('status', '!=', 'destroyed')
                ->whereNotNull('retention_until_year')
                ->where('retention_until_year', '<=', $currentYear + 1)
                ->count(),
            'total_prints' => (int) (clone $boxQuery)->sum('print_count'),
        ];

        $overdueMovements = (clone $movementQuery)
            ->with(['archiveBox.department'])
            ->whereNull('returned_at')
            ->whereNotNull('due_at')
            ->whereDate('due_at', '<', today())
            ->orderBy('due_at')
            ->limit(6)
            ->get();

        $recentBoxes = (clone $boxQuery)
            ->with(['department'])
            ->withCount('entries')
            ->latest()
            ->limit(6)
            ->get();

        $recentBatches = (clone $batchQuery)
            ->with(['user', 'department'])
            ->latest()
            ->limit(5)
            ->get();

        $departments = $scopedDeptId
            ? Department::where('id', $scopedDeptId)->get()
            : Department::where('is_active', true)->orderBy('id')->get();

        // For single-service view, show breakdown by Cabinet inside their office; for global admin view, show by Department
        $cabinetBreakdown = $activeDeptId
            ? (clone $boxQuery)
                ->selectRaw("COALESCE(NULLIF(cabinet, ''), 'خزانة غير محددة') as label, COUNT(*) as total")
                ->groupBy('label')
                ->orderByDesc('total')
                ->get()
            : collect();

        $departmentBreakdown = $activeDeptId
            ? collect()
            : Department::withCount('archiveBoxes')
                ->where('is_active', true)
                ->orderByDesc('archive_boxes_count')
                ->get();

        return view('dashboard', compact(
            'stats',
            'overdueMovements',
            'recentBoxes',
            'recentBatches',
            'departmentBreakdown',
            'cabinetBreakdown',
            'departments',
            'activeDepartment',
            'scopedDeptId'
        ));
    }
}
