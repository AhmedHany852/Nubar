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
        $data = $request->validate(['name' => 'required|string|max:100']);

        $icon->update($data);
        ActivityLog::record('icon_updated', $icon);

        return back()->with('success', 'تم تعديل الاسم');
    }

    public function destroy(Icon $icon)
    {
        // الملفات والفولدرات اللي بتستخدمها بترجع للأيقونة الافتراضية (nullOnDelete)
        ActivityLog::record('icon_deleted', $icon);
        Storage::disk('public')->delete($icon->image_path);
        $icon->delete();

        return back()->with('success', 'تم حذف الأيقونة');
    }
}
