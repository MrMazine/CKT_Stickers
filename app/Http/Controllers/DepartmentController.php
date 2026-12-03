<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::withCount(['archiveBoxes', 'templates', 'users'])
            ->orderBy('id')
            ->get();

        return view('departments.index', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', 'unique:departments,code'],
            'name_ar' => ['required', 'string', 'max:190'],
            'name_fr' => ['nullable', 'string', 'max:190'],
            'header_ar' => ['required', 'string'],
            'header_fr' => ['nullable', 'string'],
            'default_color' => ['required', 'string', 'max:30'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('logos', 'public');
        }

        Department::create([
            'code' => strtoupper($validated['code']),
            'name_ar' => $validated['name_ar'],
            'name_fr' => $validated['name_fr'] ?? null,
            'header_ar' => $validated['header_ar'],
            'header_fr' => $validated['header_fr'] ?? null,
            'default_color' => $validated['default_color'],
            'logo_path' => $logoPath,
            'is_active' => true,
        ]);

        return back()->with('success', 'تمت إضافة المصلحة بنجاح.');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', 'unique:departments,code,' . $department->id],
            'name_ar' => ['required', 'string', 'max:190'],
            'name_fr' => ['nullable', 'string', 'max:190'],
            'header_ar' => ['required', 'string'],
            'header_fr' => ['nullable', 'string'],
            'default_color' => ['required', 'string', 'max:30'],
            'is_active' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            if ($department->logo_path) {
                Storage::disk('public')->delete($department->logo_path);
            }
            $department->logo_path = $request->file('logo')->store('logos', 'public');
        }

        $department->fill([
            'code' => strtoupper($validated['code']),
            'name_ar' => $validated['name_ar'],
            'name_fr' => $validated['name_fr'] ?? null,
            'header_ar' => $validated['header_ar'],
            'header_fr' => $validated['header_fr'] ?? null,
            'default_color' => $validated['default_color'],
            'is_active' => $request->boolean('is_active', true),
        ])->save();

        return back()->with('success', 'تم تحديث إعدادات المصلحة والشعار بنجاح.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->archiveBoxes()->exists()) {
            return back()->with('error', 'لا يمكن حذف مصلحة تحتوي على علب أرشيف مسجلة. يمكنك تعطيلها بدلاً من ذلك.');
        }

        if ($department->logo_path) {
            Storage::disk('public')->delete($department->logo_path);
        }

        $department->delete();
        return back()->with('success', 'تم حذف المصلحة بنجاح.');
    }
}
