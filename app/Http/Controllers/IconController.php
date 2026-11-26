<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Icon;
use Illuminate\Http\Request;

class IconController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'name'  => 'required|string|max:100',
            // بدون SVG عمداً: ممكن يحتوي سكربتات
            'image' => 'required|image|mimes:png,jpg,jpeg,webp|max:512',
        ]);

        $icon = Icon::create([
            'name'       => $data['name'],
            'image_path' => $request->file('image')->store('icons', 'public'),
            'is_custom'  => true,
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('icon_created', $icon);

        return back()->with('success', 'تم رفع الأيقونة');
    }
}
