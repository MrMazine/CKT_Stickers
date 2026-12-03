<?php

namespace App\Http\Controllers;

use App\Models\ArchiveBox;
use App\Models\Department;
use App\Models\LabelTemplate;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $scopedDeptId = $user?->scopedDepartmentId();

        $departments = $scopedDeptId
            ? Department::where('id', $scopedDeptId)->get()
            : Department::where('is_active', true)->orderBy('id')->get();

        $activeDeptId = $scopedDeptId
            ?: ($request->filled('department_id') ? $request->integer('department_id') : ($user?->department_id ?: $departments->first()?->id));

        $activeDepartment = $departments->firstWhere('id', $activeDeptId) ?: $departments->first();

        $templates = LabelTemplate::with('department')
            ->when($activeDepartment, fn ($q) => $q->where('department_id', $activeDepartment->id))
            ->orderBy('id')
            ->get();

        // Live office cabinets & shelves map for THIS specific service/office
        $boxes = ArchiveBox::with('department')
            ->when($activeDepartment, fn ($q) => $q->where('department_id', $activeDepartment->id))
            ->where('status', '!=', 'destroyed')
            ->get();

        $officeMap = $boxes->groupBy(fn ($b) => $b->room ?: ('مكتب ' . ($activeDepartment?->name_ar ?? 'المصلحة')))
            ->map(function ($officeBoxes) {
                return [
                    'total' => $officeBoxes->count(),
                    'lent' => $officeBoxes->where('status', 'lent')->count(),
                    'cabinets' => $officeBoxes->groupBy(fn ($b) => $b->cabinet ?: 'خزانة غير محددة')
                        ->map(fn ($cabBoxes) => [
                            'count' => $cabBoxes->count(),
                            'shelves' => $cabBoxes->pluck('shelf')->filter()->unique()->sort()->values(),
                            'titles' => $cabBoxes->pluck('title_ar')->take(3)->values(),
                        ]),
                ];
            });

        // Subject-level color-coding system inside a single office
        $topicColorGuide = $templates->map(fn ($t) => [
            'name_ar' => $t->name_ar,
            'name_fr' => $t->name_fr,
            'code' => $t->classification_code ?: '—',
            'color' => $t->default_color,
            'format' => $t->default_format,
            'retention_years' => $t->retention_years,
            'final_disposition' => $t->final_disposition,
        ]);

        return view('guide.index', compact(
            'departments',
            'activeDepartment',
            'scopedDeptId',
            'templates',
            'officeMap',
            'topicColorGuide'
        ));
    }
}
