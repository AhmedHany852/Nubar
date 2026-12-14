<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryOption;
use App\Models\TreasurySheet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Manages dynamic treasury dropdown options and treasury sheets.
 */
class TreasurySettingsController extends Controller
{
    public function index()
    {
        $grouped = TreasuryOption::orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->groupBy('category');

        $sheets = TreasurySheet::with(['parentSheet', 'custodian'])
            ->orderByRaw("CASE WHEN sheet_type = 'main' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        return view('treasury.settings', [
            'categories' => TreasuryOption::CATEGORIES,
            'grouped'    => $grouped,
            'sheets'     => $sheets,
            'mainSheets' => $sheets->where('sheet_type', '!=', TreasurySheet::TYPE_SUB)->values(),
            'users'      => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category'   => ['required', Rule::in(array_keys(TreasuryOption::CATEGORIES))],
            'label'      => [
                'required',
                'string',
                'max:150',
                Rule::unique('treasury_options', 'label')->where('category', $request->input('category')),
            ],
            'label_en'   => 'nullable|string|max:150',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $opt = TreasuryOption::create([
            'category'   => $data['category'],
            'label'      => trim($data['label']),
            'label_en'   => filled($data['label_en'] ?? null) ? trim($data['label_en']) : null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active'  => true,
        ]);

        ActivityLog::record('treasury_option_saved', $opt, ['label' => $opt->label]);
        return back()->with('success', __('تمت إضافة الخيار بنجاح'));
    }

    public function update(Request $request, TreasuryOption $option)
    {
        $data = $request->validate([
            'label'      => [
                'required',
                'string',
                'max:150',
                Rule::unique('treasury_options', 'label')
                    ->where('category', $option->category)
                    ->ignore($option->id),
            ],
            'label_en'   => 'nullable|string|max:150',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'is_active'  => 'nullable|boolean',
        ]);

        $option->update([
            'label'      => trim($data['label']),
            'label_en'   => filled($data['label_en'] ?? null) ? trim($data['label_en']) : null,
            'sort_order' => $data['sort_order'] ?? $option->sort_order,
            'is_active'  => $request->boolean('is_active'),
        ]);

        ActivityLog::record('treasury_option_saved', $option, ['label' => $option->label]);
        return back()->with('success', __('تم تحديث الخيار'));
    }

    public function destroy(TreasuryOption $option)
    {
        ActivityLog::record('treasury_option_saved', $option, ['deleted' => $option->label]);
        $option->delete();

        return back()->with('success', __('تم حذف الخيار'));
    }
}
