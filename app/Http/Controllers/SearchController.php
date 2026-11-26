<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\StoredFile;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * /search?q=فاتورة&icon_id=5&ext=pdf
     * البحث في اسم الملف ومحتواه، والنتايج متفلترة على صلاحيات المستخدم.
     */
    public function index(Request $request)
    {
        $user   = $request->user();
        $q      = trim((string) $request->query('q'));
        $iconId = $request->query('icon_id');
        $ext    = $request->query('ext');
        $like   = '%' . addcslashes($q, '%_\\') . '%';

        $files = StoredFile::visibleTo($user)
            ->with(['icon', 'folder'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($like) {
                $w->where('name', 'like', $like)->orWhere('content_text', 'like', $like);
            }))
            ->when($iconId, fn ($query) => $query->where('icon_id', $iconId))
            ->when($ext, fn ($query) => $query->where('extension', $ext))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        $folders = Folder::visibleTo($user)
            ->with('icon')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', $like))
            ->when($iconId, fn ($query) => $query->where('icon_id', $iconId))
            ->limit(20)->get();

        return view('search.index', compact('files', 'folders', 'q', 'iconId'));
    }
}
