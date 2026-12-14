<?php

namespace App\Http\Controllers\Tasks;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\TaskBoard;
use Illuminate\Http\Request;

class TaskSettingsController extends Controller
{
    public function index()
    {
        $config = Setting::tasksConfig();
        $boards = TaskBoard::withCount('tasks')->orderBy('sort_order')->orderBy('name')->get();

        return view('tasks.settings', compact('config', 'boards'));
    }

    public function updateConfig(Request $request)
    {
        abort_unless($request->user()->hasPermission('tasks.settings'), 403, __('صلاحية السوبر أدمن مطلوبة لتعديل إعدادات المهام.'));

        $data = $request->validate([
            'tasks_stale_days'                   => 'required|integer|min:1|max:90',
            'tasks_default_due_hours'            => 'required|integer|min:1|max:720',
            'tasks_auto_progress_from_checklist' => 'nullable|boolean',
        ]);

        Setting::write('tasks_stale_days', $data['tasks_stale_days']);
        Setting::write('tasks_default_due_hours', $data['tasks_default_due_hours']);
        Setting::write('tasks_auto_progress_from_checklist', $request->boolean('tasks_auto_progress_from_checklist') ? '1' : '0');

        ActivityLog::record('task_settings_updated', null, []);

        return back()->with('success', __('تم حفظ إعدادات المهام بنجاح'));
    }

    public function storeBoard(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('صلاحية السوبر أدمن مطلوبة لإدارة لوحات المهام.'));

        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'name_en'     => 'nullable|string|max:120',
            'color'       => 'required|in:' . implode(',', array_keys(TaskBoard::COLORS)),
            'icon'        => 'nullable|string|max:15',
            'description' => 'nullable|string|max:300',
            'sort_order'  => 'required|integer|min:1|max:100',
        ]);

        TaskBoard::create([
            'name'        => $data['name'],
            'name_en'     => $data['name_en'] ?? null,
            'color'       => $data['color'],
            'icon'        => filled($data['icon'] ?? null) ? $data['icon'] : '📋',
            'description' => $data['description'] ?? null,
            'sort_order'  => $data['sort_order'],
            'created_by'  => $request->user()->id,
        ]);

        return back()->with('success', __('تم إضافة لوحة المهام بنجاح'));
    }

    public function destroyBoard(Request $request, TaskBoard $board)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        abort_if($board->tasks()->exists(), 422, __('لا يمكن حذف لوحة مرتبطة بمهام حالية.'));
        $board->delete();

        return back()->with('success', __('تم حذف لوحة المهام'));
    }
}
