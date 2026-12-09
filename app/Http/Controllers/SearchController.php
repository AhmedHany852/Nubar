<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use App\Models\Setting;
use App\Services\SearchEngine;
use Illuminate\Http\Request;

/**
 * Handles general smart search and dedicated in-file content search.
 */
class SearchController extends Controller
{
    public function index(Request $request, SearchEngine $engine)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $iconId = $request->query('icon_id');
        $ext = $request->query('ext');
        $sensitivity = $request->query('sensitivity', Setting::searchSensitivity());

        $result = $engine->searchAll($user, $q, [
            'icon_id'     => $iconId,
            'ext'         => $ext,
            'sensitivity' => $sensitivity,
        ]);

        return view('search.index', [
            'folders'     => $result['folders'],
            'files'       => $result['files'],
            'q'           => $q,
            'iconId'      => $iconId,
            'ext'         => $ext,
            'sensitivity' => $result['sensitivity'],
        ]);
    }

    public function content(Request $request, SearchEngine $engine)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $ext = $request->query('ext');
        $folderId = $request->query('folder_id');
        $sensitivity = $request->query('sensitivity', Setting::searchSensitivity());

        $result = $engine->searchContent($user, $q, [
            'ext'         => $ext,
            'folder_id'   => $folderId,
            'sensitivity' => $sensitivity,
        ]);

        $folders = Folder::visibleTo($user)->orderBy('name')->get(['id', 'name', 'name_en']);

        return view('search.content', [
            'results'     => $result['results'],
            'stats'       => $result['stats'],
            'q'           => $q,
            'ext'         => $ext,
            'folderId'    => $folderId,
            'sensitivity' => $result['sensitivity'],
            'folders'     => $folders,
        ]);
    }
}
