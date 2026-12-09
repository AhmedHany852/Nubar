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
            'name'    => 'required|string|max:100',
            'name_en' => 'nullable|string|max:100',
            'image'   => 'required|file|mimes:png,jpg,jpeg,webp,gif|max:512',
        ]);

        $path = $request->file('image')->store('icons', 'public');
        $icon = Icon::create([
            'name'       => trim($data['name']),
            'name_en'    => filled($data['name_en'] ?? null) ? trim($data['name_en']) : null,
            'image_path' => $path,
            'is_custom'  => true,
            'created_by' => auth()->id(),
        ]);

        ActivityLog::record('icon_created', $icon);
        return back()->with('success', __('تم رفع الأيقونة'));
    }
}
