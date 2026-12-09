<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\CrmStage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CrmLeadController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $source = $request->query('source');
        $rating = $request->query('rating');
        $ownerId = $request->query('owner_id');

        $leads = CrmLead::visibleTo($user)
            ->with(['owner', 'convertedAccount', 'convertedDeal'])
            ->when($q !== '', fn ($qry) => $qry->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('company_name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('mobile', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            }))
            ->when(filled($status), fn ($qry) => $qry->where('status', $status))
            ->when(filled($source), fn ($qry) => $qry->where('source', $source))
            ->when(filled($rating), fn ($qry) => $qry->where('rating', $rating))
            ->when(filled($ownerId), fn ($qry) => $qry->where('owner_id', $ownerId))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $leadAgg = CrmLead::visibleTo($user)->selectRaw("
            COUNT(*) as total_cnt,
            SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_cnt,
            SUM(CASE WHEN status = 'qualified' THEN 1 ELSE 0 END) as qualified_cnt,
            SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted_cnt,
            SUM(CASE WHEN rating = 'hot' AND status NOT IN ('converted', 'lost') THEN 1 ELSE 0 END) as hot_cnt,
            COALESCE(SUM(CASE WHEN status NOT IN ('lost', 'converted') THEN estimated_value ELSE 0 END), 0) as est_value
        ")->first();

        $summary = [
            'total'     => (int) ($leadAgg->total_cnt ?? 0),
            'new'       => (int) ($leadAgg->new_cnt ?? 0),
            'qualified' => (int) ($leadAgg->qualified_cnt ?? 0),
            'converted' => (int) ($leadAgg->converted_cnt ?? 0),
            'hot'       => (int) ($leadAgg->hot_cnt ?? 0),
            'est_value' => (float) ($leadAgg->est_value ?? 0),
        ];

        $owners = User::activeChoices(60, array_filter([$user->id, $ownerId]));
        $stages = CrmStage::orderBy('sort_order')->get();
        $crmConfig = Setting::crmConfig();

        return view('crm.leads.index', compact('leads', 'summary', 'owners', 'stages', 'crmConfig'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:160',
            'company_name'    => 'nullable|string|max:180',
            'job_title'       => 'nullable|string|max:120',
            'phone'           => 'nullable|string|max:40',
            'mobile'          => 'nullable|string|max:40',
            'whatsapp'        => 'nullable|string|max:40',
            'email'           => 'nullable|email|max:160',
            'source'          => 'required|in:' . implode(',', array_keys(CrmLead::SOURCES)),
            'status'          => 'nullable|in:' . implode(',', array_keys(CrmLead::STATUSES)),
            'rating'          => 'required|in:hot,warm,cold',
            'estimated_value' => 'nullable|numeric|min:0|max:999999999.99',
            'currency'        => 'nullable|string|max:12',
            'owner_id'        => 'nullable|exists:users,id',
            'notes'           => 'nullable|string|max:2000',
        ]);

        $crmConfig = Setting::crmConfig();
        $lead = new CrmLead([
            'code'            => CrmLead::nextCode(),
            'name'            => $data['name'],
            'company_name'    => $data['company_name'] ?? null,
            'job_title'       => $data['job_title'] ?? null,
            'phone'           => $data['phone'] ?? null,
            'mobile'          => $data['mobile'] ?? null,
            'whatsapp'        => $data['whatsapp'] ?? ($data['mobile'] ?? $data['phone'] ?? null),
            'email'           => $data['email'] ?? null,
            'source'          => $data['source'],
            'status'          => $data['status'] ?? 'new',
            'rating'          => $data['rating'],
            'estimated_value' => (float) ($data['estimated_value'] ?? 0),
            'currency'        => strtoupper((string) ($data['currency'] ?? $crmConfig['default_currency'])),
            'owner_id'        => $data['owner_id'] ?? $request->user()->id,
            'notes'           => $data['notes'] ?? null,
            'created_by'      => $request->user()->id,
        ]);
        $lead->score = $lead->computeScore();
        $lead->save();

        ActivityLog::record('crm_lead_saved', null, ['name' => $lead->name]);

        return back()->with('success', __('تم إضافة العميل المحتمل بنجاح'));
    }

    public function update(Request $request, CrmLead $lead)
    {
        abort_unless($lead->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل العميل المحتمل ده.'));

        $data = $request->validate([
            'name'            => 'required|string|max:160',
            'company_name'    => 'nullable|string|max:180',
            'job_title'       => 'nullable|string|max:120',
            'phone'           => 'nullable|string|max:40',
            'mobile'          => 'nullable|string|max:40',
            'whatsapp'        => 'nullable|string|max:40',
            'email'           => 'nullable|email|max:160',
            'source'          => 'required|in:' . implode(',', array_keys(CrmLead::SOURCES)),
            'status'          => 'required|in:' . implode(',', array_keys(CrmLead::STATUSES)),
            'rating'          => 'required|in:hot,warm,cold',
            'estimated_value' => 'nullable|numeric|min:0|max:999999999.99',
            'lost_reason'     => 'nullable|string|max:255',
            'owner_id'        => 'nullable|exists:users,id',
            'notes'           => 'nullable|string|max:2000',
        ]);

        $lead->fill([
            'name'            => $data['name'],
            'company_name'    => $data['company_name'] ?? null,
            'job_title'       => $data['job_title'] ?? null,
            'phone'           => $data['phone'] ?? null,
            'mobile'          => $data['mobile'] ?? null,
            'whatsapp'        => $data['whatsapp'] ?? null,
            'email'           => $data['email'] ?? null,
            'source'          => $data['source'],
            'status'          => $data['status'],
            'rating'          => $data['rating'],
            'estimated_value' => (float) ($data['estimated_value'] ?? 0),
            'lost_reason'     => $data['lost_reason'] ?? null,
            'owner_id'        => $data['owner_id'] ?? $lead->owner_id,
            'notes'           => $data['notes'] ?? null,
        ]);
        $lead->score = $lead->computeScore();
        $lead->save();

        ActivityLog::record('crm_lead_saved', null, ['name' => $lead->name]);

        return back()->with('success', __('تم تحديث بيانات العميل المحتمل'));
    }

    public function convert(Request $request, CrmLead $lead)
    {
        abort_unless($lead->isAccessibleBy($request->user()), 403, __('مش مسموحلك تحول العميل المحتمل ده.'));
        abort_if($lead->status === 'converted' && $lead->converted_deal_id, 422, __('تم تحويل هذا العميل بالفعل.'));

        $data = $request->validate([
            'account_name'        => 'required|string|max:180',
            'deal_title'          => 'required|string|max:200',
            'stage_id'            => 'required|exists:crm_stages,id',
            'amount'              => 'required|numeric|min:0|max:999999999.99',
            'expected_close_date' => 'nullable|date',
            'owner_id'            => 'nullable|exists:users,id',
        ]);

        $deal = DB::transaction(function () use ($request, $lead, $data) {
            $ownerId = $data['owner_id'] ?? $lead->owner_id ?? $request->user()->id;

            $account = CrmAccount::create([
                'code'         => CrmAccount::nextCode(),
                'name'         => $data['account_name'],
                'phone'        => $lead->phone,
                'mobile'       => $lead->mobile,
                'email'        => $lead->email,
                'rating'       => $lead->rating,
                'account_type' => 'prospect',
                'owner_id'     => $ownerId,
                'notes'        => $lead->notes,
                'created_by'   => $request->user()->id,
            ]);

            $contact = CrmContact::create([
                'account_id' => $account->id,
                'name'       => $lead->name,
                'job_title'  => $lead->job_title,
                'phone'      => $lead->phone,
                'mobile'     => $lead->mobile,
                'whatsapp'   => $lead->whatsapp ?? $lead->mobile ?? $lead->phone,
                'email'      => $lead->email,
                'is_primary' => true,
                'created_by' => $request->user()->id,
            ]);

            $stage = CrmStage::findOrFail($data['stage_id']);

            $deal = CrmDeal::create([
                'code'                => CrmDeal::nextCode(),
                'title'               => $data['deal_title'],
                'account_id'          => $account->id,
                'contact_id'          => $contact->id,
                'lead_id'             => $lead->id,
                'stage_id'            => $stage->id,
                'owner_id'            => $ownerId,
                'amount'              => (float) $data['amount'],
                'currency'            => $lead->currency ?: Setting::crmConfig()['default_currency'],
                'probability'         => $stage->probability,
                'expected_close_date' => $data['expected_close_date'] ?? now()->addDays(14)->toDateString(),
                'source'              => $lead->source,
                'priority'            => $lead->rating === 'hot' ? 'high' : 'medium',
                'last_activity_at'    => now(),
                'notes'               => $lead->notes,
                'created_by'          => $request->user()->id,
            ]);

            $lead->update([
                'status'               => 'converted',
                'score'                => 100,
                'converted_account_id' => $account->id,
                'converted_deal_id'    => $deal->id,
                'converted_at'         => now(),
            ]);

            CrmActivity::where('lead_id', $lead->id)->update([
                'account_id' => $account->id,
                'deal_id'    => $deal->id,
                'contact_id' => $contact->id,
            ]);

            return $deal;
        });

        ActivityLog::record('crm_lead_converted', null, ['name' => $deal->title]);

        return redirect()->route('crm.deals.show', $deal)
            ->with('success', __('تم تحويل العميل المحتمل إلى حساب وصفقة بنجاح'));
    }

    public function destroy(Request $request, CrmLead $lead)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || (int) $lead->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف العميل المحتمل ده.'));

        $lead->delete();
        return back()->with('success', __('تم حذف العميل المحتمل'));
    }

    public function exportCsv(Request $request)
    {
        $user = $request->user();
        return response()->streamDownload(function () use ($user) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Code', 'Name', 'Company', 'Phone', 'Mobile', 'Email', 'Source', 'Status', 'Rating', 'Score', 'Est Value', 'Owner']);
            CrmLead::visibleTo($user)->with('owner')->orderByDesc('id')->chunk(500, function ($leads) use ($out) {
                foreach ($leads as $l) {
                    fputcsv($out, [
                        $l->code, $l->name, $l->company_name, $l->phone, $l->mobile, $l->email,
                        $l->source, $l->status, $l->rating, $l->score, $l->estimated_value, $l->owner?->name,
                    ]);
                }
            });
            fclose($out);
        }, 'crm-leads-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
