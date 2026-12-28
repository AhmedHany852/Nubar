<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryOption;
use App\Models\TreasurySectorLeader;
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

        $sheets = TreasurySheet::with(['parentSheet', 'custodian', 'sectorHead'])
            ->orderByRaw("CASE WHEN sheet_type = 'main' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $sectorLeaders = TreasurySectorLeader::with('headUser')
            ->orderBy('sector_name')
            ->get();

        $sectorOptions = collect($grouped->get('sector', collect()))
            ->pluck('label')
            ->merge($sectorLeaders->pluck('sector_name'))
            ->merge($sheets->pluck('sector'))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique(fn ($s) => mb_strtolower($s, 'UTF-8'))
            ->values();

        $hasUserTitle = User::hasJobTitleColumn();
        $userCols = $hasUserTitle ? ['id', 'name', 'job_title', 'email'] : ['id', 'name', 'email'];
        $users = User::with('hrEmployee')->where('is_active', true)->orderBy('name')->get($userCols);

        $leaderSectorByUserId = $sectorLeaders
            ->filter(fn ($sl) => $sl->head_user_id)
            ->keyBy(fn ($sl) => (int) $sl->head_user_id);

        $usersMetaMap = [];
        foreach ($users as $u) {
            $title = $u->resolved_job_title;
            $usersMetaMap[(string) $u->id] = [
                'id'       => (string) $u->id,
                'name'     => (string) $u->name,
                'title'    => $title,
                'label'    => $title !== '' ? ($u->name . ' — ' . $title) : (string) $u->name,
                'sector'   => (string) ($leaderSectorByUserId->get((int) $u->id)?->sector_name ?? ''),
                'edit_url' => route('admin.users.edit', $u),
            ];
        }

        return view('treasury.settings', [
            'categories'    => TreasuryOption::CATEGORIES,
            'grouped'       => $grouped,
            'sheets'        => $sheets,
            'mainSheets'    => $sheets->where('sheet_type', '!=', TreasurySheet::TYPE_SUB)->values(),
            'users'         => $users,
            'usersMetaMap'  => $usersMetaMap,
            'sectorLeaders' => $sectorLeaders,
            'sectorOptions' => $sectorOptions,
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

    public function storeSectorLeader(Request $request)
    {
        $data = $request->validate([
            'sector_name'        => 'required|string|max:150',
            'head_user_id'       => 'nullable|exists:users,id',
            'head_name'          => 'nullable|string|max:150',
            'notes'              => 'nullable|string|max:250',
        ]);

        $sectorName = trim($data['sector_name']);
        $payload = $this->buildSectorLeaderPayload($data);

        $existing = TreasurySectorLeader::whereRaw('LOWER(TRIM(sector_name)) = ?', [mb_strtolower($sectorName, 'UTF-8')])->first();
        if ($existing) {
            $existing->update(array_merge(['sector_name' => $sectorName], $payload));
            $leader = $existing;
        } else {
            $leader = TreasurySectorLeader::create(array_merge(['sector_name' => $sectorName], $payload));
        }

        if (!TreasuryOption::where('category', 'sector')->whereRaw('LOWER(TRIM(label)) = ?', [mb_strtolower($sectorName, 'UTF-8')])->exists()) {
            TreasuryOption::create([
                'category'   => 'sector',
                'label'      => $sectorName,
                'sort_order' => 0,
                'is_active'  => true,
            ]);
        }

        ActivityLog::record('treasury_option_saved', $leader, ['sector' => $sectorName]);

        return back()->with('success', __('تم حفظ المسؤول عن القطاع بنجاح'));
    }

    public function updateSectorLeader(Request $request, TreasurySectorLeader $leader)
    {
        $data = $request->validate([
            'sector_name'  => [
                'required',
                'string',
                'max:150',
                Rule::unique('treasury_sector_leaders', 'sector_name')->ignore($leader->id),
            ],
            'head_user_id' => 'nullable|exists:users,id',
            'head_name'    => 'nullable|string|max:150',
            'notes'        => 'nullable|string|max:250',
        ]);

        $sectorName = trim($data['sector_name']);
        $payload = $this->buildSectorLeaderPayload($data);

        $leader->update(array_merge(['sector_name' => $sectorName], $payload));
        ActivityLog::record('treasury_option_saved', $leader, ['sector' => $sectorName]);

        return back()->with('success', __('تم تحديث المسؤول عن القطاع بنجاح'));
    }

    public function destroySectorLeader(TreasurySectorLeader $leader)
    {
        ActivityLog::record('treasury_option_saved', $leader, ['deleted_sector' => $leader->sector_name]);
        $leader->delete();

        return back()->with('success', __('تم حذف ربط القطاع'));
    }

    private function buildSectorLeaderPayload(array $data): array
    {
        $headUserId = !empty($data['head_user_id']) ? (int) $data['head_user_id'] : null;
        $headName = filled($data['head_name'] ?? null) ? trim((string) $data['head_name']) : null;
        if ($headUserId) {
            $user = User::with('hrEmployee')->find($headUserId);
            if ($user) {
                if (!$headName) {
                    $headName = $user->display_label_with_title;
                } else {
                    // Auto-remember newly entered job title on user profile if empty
                    $extracted = User::extractTitleFromLabel($headName, (string) $user->name);
                    if ($extracted !== '' && User::hasJobTitleColumn() && !filled($user->job_title)) {
                        $user->job_title = mb_substr($extracted, 0, 150);
                        $user->save();
                        User::clearDirectoryCache();
                    }
                    if ($extracted !== '' && mb_strtolower($headName, 'UTF-8') === mb_strtolower($extracted, 'UTF-8')) {
                        $headName = $user->name . ' — ' . $extracted;
                    }
                }
            }
        }

        return [
            'head_user_id'     => $headUserId,
            'head_name'        => $headName,
            'manager_user_ids' => null,
            'managers'         => null,
            'notes'            => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
        ];
    }
}
