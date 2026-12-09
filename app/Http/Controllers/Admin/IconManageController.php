<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Icon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class IconManageController extends Controller
{
    public function index()
    {
        return view('admin.icons.index', [
            'allIcons' => Icon::withCount(['files', 'folders'])->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Icon $icon)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
        ]);
        $icon->update([
            'name'    => trim($data['name']),
            'name_en' => filled($data['name_en'] ?? null) ? trim($data['name_en']) : null,
        ]);
        ActivityLog::record('icon_updated', $icon);

        return back()->with('success', __('تم تعديل الاسم'));
    }

    public function destroy(Icon $icon)
    {
        ActivityLog::record('icon_deleted', $icon);
        Storage::disk('public')->delete($icon->image_path);
        $icon->delete();

        return back()->with('success', __('تم حذف الأيقونة'));
    }
}
