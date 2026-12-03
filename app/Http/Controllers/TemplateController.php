<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\LabelTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $scopedDeptId = $request->user()?->scopedDepartmentId();

        $departments = $scopedDeptId
            ? Department::where('id', $scopedDeptId)->get()
            : Department::orderBy('id')->get();

        $query = LabelTemplate::with('department')->orderBy('department_id')->orderBy('id');

        if ($scopedDeptId) {
            $query->where('department_id', $scopedDeptId);
        } elseif ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        $templates = $query->get();

        return view('templates.index', compact('templates', 'departments', 'scopedDeptId'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name_ar' => ['required', 'string', 'max:190'],
            'name_fr' => ['nullable', 'string', 'max:190'],
            'title_ar' => ['required', 'string', 'max:255'],
            'title_fr' => ['nullable', 'string', 'max:255'],
            'default_details' => ['nullable', 'string'],
            'default_color' => ['required', 'string', 'max:30'],
            'custom_hex' => ['nullable', 'string', 'max:12'],
            'default_format' => ['required', 'in:spine-wide,spine-narrow,cover-a5,cover-full,custom'],
            'custom_width_mm' => ['nullable', 'integer', 'min:25', 'max:200'],
            'custom_height_mm' => ['nullable', 'integer', 'min:25', 'max:285'],
            'language_mode' => ['nullable', 'in:ar,fr,bi'],
            'classification_code' => ['nullable', 'string', 'max:60'],
            'retention_years' => ['nullable', 'integer', 'min:1', 'max:200'],
            'final_disposition' => ['nullable', 'in:conservation,elimination,tri'],
        ]);

        if ($scopedDeptId = $request->user()?->scopedDepartmentId()) {
            $validated['department_id'] = $scopedDeptId;
        }

        $template = LabelTemplate::create(array_merge($validated, [
            'language_mode' => $validated['language_mode'] ?? 'ar',
            'retention_years' => $validated['retention_years'] ?? 10,
            'final_disposition' => $validated['final_disposition'] ?? 'conservation',
            'is_system' => false,
        ]));

        if ($request->expectsJson()) {
            $template->load('department');
            return response()->json([
                'message' => 'تم حفظ النموذج بنجاح وإضافته للقائمة.',
                'template' => $template,
            ], 201);
        }

        return back()->with('success', 'تمت إضافة النموذج الجديد بنجاح.');
    }

    public function update(Request $request, LabelTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($template->department_id), 403);

        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'name_ar' => ['required', 'string', 'max:190'],
            'name_fr' => ['nullable', 'string', 'max:190'],
            'title_ar' => ['required', 'string', 'max:255'],
            'title_fr' => ['nullable', 'string', 'max:255'],
            'default_details' => ['nullable', 'string'],
            'default_color' => ['required', 'string', 'max:30'],
            'default_format' => ['required', 'in:spine-wide,spine-narrow,cover-a5,cover-full,custom'],
            'language_mode' => ['required', 'in:ar,fr,bi'],
            'classification_code' => ['nullable', 'string', 'max:60'],
            'retention_years' => ['required', 'integer', 'min:1', 'max:200'],
            'final_disposition' => ['required', 'in:conservation,elimination,tri'],
        ]);

        $template->update($validated);

        return back()->with('success', 'تم تحديث النموذج بنجاح.');
    }

    public function destroy(Request $request, LabelTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->canAccessDepartment($template->department_id), 403);
        $template->delete();
        return back()->with('success', 'تم حذف النموذج بنجاح.');
    }
}
