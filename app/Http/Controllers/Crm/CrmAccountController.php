<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmContact;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Http\Request;

class CrmAccountController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $type = $request->query('account_type');
        $rating = $request->query('rating');

        $accounts = CrmAccount::visibleTo($user)
            ->with(['owner', 'folder'])
            ->withCount([
                'contacts',
                'deals'   => fn ($qry) => $qry->visibleTo($user),
                'quotes'  => fn ($qry) => $qry->visibleTo($user),
                'tickets' => fn ($qry) => $qry->visibleTo($user),
            ])
            ->withSum(['deals as won_revenue' => fn ($qry) => $qry->visibleTo($user)->whereHas('stage', fn ($s) => $s->where('is_won', true))], 'amount')
            ->withSum(['deals as open_pipeline' => fn ($qry) => $qry->visibleTo($user)->whereHas('stage', fn ($s) => $s->where('is_won', false)->where('is_lost', false))], 'amount')
            ->when($q !== '', fn ($qry) => $qry->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('name_en', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            }))
            ->when(filled($type), fn ($qry) => $qry->where('account_type', $type))
            ->when(filled($rating), fn ($qry) => $qry->where('rating', $rating))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $owners = User::activeChoices(60, [$user->id]);
        $folders = ($user->isAdmin() ? Folder::query() : Folder::visibleTo($user))->orderBy('name')->limit(80)->get();

        return view('crm.accounts.index', compact('accounts', 'owners', 'folders'));
    }

    public function show(Request $request, CrmAccount $account)
    {
        $user = $request->user();
        abort_unless($account->isAccessibleBy($user), 403, __('مش مسموحلك تشوف العميل ده.'));

        $account->load([
            'owner',
            'folder',
            'contacts'   => fn ($q) => $q->orderByDesc('is_primary')->orderBy('name'),
            'deals'      => fn ($q) => $q->visibleTo($user)->with(['stage', 'owner'])->latest('id'),
            'quotes'     => fn ($q) => $q->visibleTo($user)->with('deal')->latest('id'),
            'activities' => fn ($q) => $q->visibleTo($user)->with('assignee')->latest('id')->limit(30),
            'tickets'    => fn ($q) => $q->visibleTo($user)->with('assignee')->latest('id'),
        ]);

        $wonTotal = (float) $account->deals->filter(fn ($d) => $d->stage?->is_won)->sum('amount');
        $openTotal = (float) $account->deals->filter(fn ($d) => !$d->stage?->is_won && !$d->stage?->is_lost)->sum('amount');

        $owners = User::activeChoices(60, array_filter([$user->id, $account->owner_id]));
        $folders = ($user->isAdmin() ? Folder::query() : Folder::visibleTo($user))->orderBy('name')->limit(80)->get();
        $stages = \App\Models\CrmStage::orderBy('sort_order')->get();

        return view('crm.accounts.show', compact('account', 'wonTotal', 'openTotal', 'owners', 'folders', 'stages'));
    }

    public function quickStore(Request $request)
    {
        abort_unless(
            $request->user()->isAdmin()
            || $request->user()->hasAnyPermission(['crm.accounts', 'crm.deals', 'crm.quotes', 'crm.activities', 'crm.tickets']),
            403
        );

        $data = $request->validate([
            'name' => 'required|string|max:180',
        ]);

        $name = trim($data['name']);
        $account = CrmAccount::where('name', $name)->first();

        if (!$account) {
            $account = CrmAccount::create([
                'code'         => CrmAccount::nextCode(),
                'name'         => $name,
                'rating'       => 'warm',
                'account_type' => 'customer',
                'owner_id'     => $request->user()->id,
                'created_by'   => $request->user()->id,
            ]);
            ActivityLog::record('crm_account_created', $account, ['name' => $account->name]);
        }

        return response()->json([
            'id'    => $account->id,
            'label' => $account->display_name,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:180',
            'name_en'      => 'nullable|string|max:180',
            'industry'     => 'nullable|string|max:100',
            'phone'        => 'nullable|string|max:40',
            'mobile'       => 'nullable|string|max:40',
            'email'        => 'nullable|email|max:160',
            'website'      => 'nullable|string|max:180',
            'city'         => 'nullable|string|max:80',
            'address'      => 'nullable|string|max:255',
            'tax_number'   => 'nullable|string|max:60',
            'rating'       => 'required|in:hot,warm,cold',
            'account_type' => 'required|in:' . implode(',', array_keys(CrmAccount::TYPES)),
            'credit_limit' => 'nullable|numeric|min:0|max:999999999.99',
            'folder_id'    => 'nullable|exists:folders,id',
            'owner_id'     => 'nullable|exists:users,id',
            'notes'        => 'nullable|string|max:2000',
        ]);

        $account = CrmAccount::create([
            'code'         => CrmAccount::nextCode(),
            'name'         => $data['name'],
            'name_en'      => $data['name_en'] ?? null,
            'industry'     => $data['industry'] ?? null,
            'phone'        => $data['phone'] ?? null,
            'mobile'       => $data['mobile'] ?? null,
            'email'        => $data['email'] ?? null,
            'website'      => $data['website'] ?? null,
            'city'         => $data['city'] ?? null,
            'address'      => $data['address'] ?? null,
            'tax_number'   => $data['tax_number'] ?? null,
            'rating'       => $data['rating'],
            'account_type' => $data['account_type'],
            'credit_limit' => (float) ($data['credit_limit'] ?? 0),
            'folder_id'    => $data['folder_id'] ?? null,
            'owner_id'     => $data['owner_id'] ?? $request->user()->id,
            'notes'        => $data['notes'] ?? null,
            'created_by'   => $request->user()->id,
        ]);

        ActivityLog::record('crm_account_saved', null, ['name' => $account->name]);

        return redirect()->route('crm.accounts.show', $account)
            ->with('success', __('تم إنشاء حساب العميل بنجاح'));
    }

    public function update(Request $request, CrmAccount $account)
    {
        abort_unless($account->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل العميل ده.'));

        $data = $request->validate([
            'name'         => 'required|string|max:180',
            'name_en'      => 'nullable|string|max:180',
            'industry'     => 'nullable|string|max:100',
            'phone'        => 'nullable|string|max:40',
            'mobile'       => 'nullable|string|max:40',
            'email'        => 'nullable|email|max:160',
            'website'      => 'nullable|string|max:180',
            'city'         => 'nullable|string|max:80',
            'address'      => 'nullable|string|max:255',
            'tax_number'   => 'nullable|string|max:60',
            'rating'       => 'required|in:hot,warm,cold',
            'account_type' => 'required|in:' . implode(',', array_keys(CrmAccount::TYPES)),
            'credit_limit' => 'nullable|numeric|min:0|max:999999999.99',
            'folder_id'    => 'nullable|exists:folders,id',
            'owner_id'     => 'nullable|exists:users,id',
            'notes'        => 'nullable|string|max:2000',
        ]);

        $account->update([
            'name'         => $data['name'],
            'name_en'      => $data['name_en'] ?? null,
            'industry'     => $data['industry'] ?? null,
            'phone'        => $data['phone'] ?? null,
            'mobile'       => $data['mobile'] ?? null,
            'email'        => $data['email'] ?? null,
            'website'      => $data['website'] ?? null,
            'city'         => $data['city'] ?? null,
            'address'      => $data['address'] ?? null,
            'tax_number'   => $data['tax_number'] ?? null,
            'rating'       => $data['rating'],
            'account_type' => $data['account_type'],
            'credit_limit' => (float) ($data['credit_limit'] ?? 0),
            'folder_id'    => $data['folder_id'] ?? null,
            'owner_id'     => $data['owner_id'] ?? $account->owner_id,
            'notes'        => $data['notes'] ?? null,
        ]);

        ActivityLog::record('crm_account_saved', null, ['name' => $account->name]);

        return back()->with('success', __('تم تحديث بيانات العميل'));
    }

    public function destroy(Request $request, CrmAccount $account)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || (int) $account->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف العميل ده.'));

        $account->delete();
        return redirect()->route('crm.accounts.index')->with('success', __('تم حذف حساب العميل'));
    }

    public function storeContact(Request $request, CrmAccount $account)
    {
        abort_unless($account->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل العميل ده.'));

        $data = $request->validate([
            'name'       => 'required|string|max:160',
            'job_title'  => 'nullable|string|max:120',
            'phone'      => 'nullable|string|max:40',
            'mobile'     => 'nullable|string|max:40',
            'whatsapp'   => 'nullable|string|max:40',
            'email'      => 'nullable|email|max:160',
            'is_primary' => 'nullable|boolean',
            'notes'      => 'nullable|string|max:255',
        ]);

        $isPrimary = $request->boolean('is_primary');
        if ($isPrimary) {
            $account->contacts()->update(['is_primary' => false]);
        }

        $account->contacts()->create([
            'name'       => $data['name'],
            'job_title'  => $data['job_title'] ?? null,
            'phone'      => $data['phone'] ?? null,
            'mobile'     => $data['mobile'] ?? null,
            'whatsapp'   => $data['whatsapp'] ?? ($data['mobile'] ?? $data['phone'] ?? null),
            'email'      => $data['email'] ?? null,
            'is_primary' => $isPrimary,
            'notes'      => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', __('تم إضافة جهة الاتصال بنجاح'));
    }

    public function destroyContact(Request $request, CrmContact $contact)
    {
        abort_unless($contact->account && $contact->account->isAccessibleBy($request->user()), 403);

        $contact->delete();
        return back()->with('success', __('تم حذف جهة الاتصال'));
    }
}
