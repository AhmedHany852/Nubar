<?php

namespace App\Http\Controllers;

use App\Models\CrmAccount;
use App\Models\CrmDeal;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LookupController extends Controller
{
    public function users(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $term = $q !== '' ? ('%' . addcslashes($q, '%_\\') . '%') : null;

        $items = User::where('is_active', true)
            ->when($term !== null, fn ($qry) => $qry->where(function ($w) use ($term) {
                $w->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term);
            }))
            ->orderBy('name')
            ->limit(30)
            ->get(['id', 'name', 'email']);

        return response()->json([
            'items' => $items->map(fn (User $u) => [
                'id'    => $u->id,
                'label' => $u->name,
                'meta'  => $u->email,
            ])->values(),
        ]);
    }

    public function crmAccounts(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canAccessCrm() || $user->canAccessTasks(), 403);

        if (!Schema::hasTable('crm_accounts')) {
            return response()->json(['items' => []]);
        }

        $q = trim((string) $request->query('q', ''));
        $term = $q !== '' ? ('%' . addcslashes($q, '%_\\') . '%') : null;

        $items = CrmAccount::visibleTo($user)
            ->when($term !== null, fn ($qry) => $qry->where(function ($w) use ($term) {
                $w->where('name', 'like', $term)
                    ->orWhere('name_en', 'like', $term)
                    ->orWhere('code', 'like', $term);
            }))
            ->orderBy('name')
            ->limit(30)
            ->get(['id', 'code', 'name', 'name_en']);

        return response()->json([
            'items' => $items->map(fn (CrmAccount $a) => [
                'id'    => $a->id,
                'label' => $a->display_name,
                'meta'  => $a->code,
            ])->values(),
        ]);
    }

    public function crmDeals(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->canAccessCrm() || $user->canAccessTasks(), 403);

        if (!Schema::hasTable('crm_deals')) {
            return response()->json(['items' => []]);
        }

        $q = trim((string) $request->query('q', ''));
        $term = $q !== '' ? ('%' . addcslashes($q, '%_\\') . '%') : null;

        $items = CrmDeal::visibleTo($user)
            ->when($term !== null, fn ($qry) => $qry->where(function ($w) use ($term) {
                $w->where('title', 'like', $term)
                    ->orWhere('code', 'like', $term);
            }))
            ->latest('id')
            ->limit(30)
            ->get(['id', 'code', 'title']);

        return response()->json([
            'items' => $items->map(fn (CrmDeal $d) => [
                'id'    => $d->id,
                'label' => $d->code . ' — ' . $d->title,
                'meta'  => $d->code,
            ])->values(),
        ]);
    }
}
