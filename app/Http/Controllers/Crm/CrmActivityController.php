<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmActivity;
use App\Models\CrmDeal;
use App\Models\CrmLead;
use App\Models\CrmTicket;
use App\Models\User;
use Illuminate\Http\Request;

class CrmActivityController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $bucket = $request->query('bucket', 'all');
        $type = $request->query('type');
        $ownerId = $request->query('assigned_to');

        $activities = CrmActivity::visibleTo($user)->with(['lead', 'account', 'deal', 'ticket', 'assignee'])
            ->when(filled($type), fn ($q) => $q->where('type', $type))
            ->when(filled($ownerId), fn ($q) => $q->where('assigned_to', $ownerId))
            ->when($bucket === 'overdue', fn ($q) => $q->where('status', 'planned')->whereNotNull('due_at')->where('due_at', '<', now()))
            ->when($bucket === 'today', fn ($q) => $q->where('status', 'planned')->whereDate('due_at', now()->toDateString()))
            ->when($bucket === 'upcoming', fn ($q) => $q->where('status', 'planned')->whereDate('due_at', '>', now()->toDateString()))
            ->when($bucket === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->orderByRaw("case status when 'planned' then 0 else 1 end")
            ->orderBy('due_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $summary = [
            'overdue'   => CrmActivity::visibleTo($user)->where('status', 'planned')->whereNotNull('due_at')->where('due_at', '<', now())->count(),
            'today'     => CrmActivity::visibleTo($user)->where('status', 'planned')->whereDate('due_at', now()->toDateString())->count(),
            'upcoming'  => CrmActivity::visibleTo($user)->where('status', 'planned')->whereDate('due_at', '>', now()->toDateString())->count(),
            'completed' => CrmActivity::visibleTo($user)->where('status', 'completed')->count(),
        ];

        $accounts = CrmAccount::visibleTo($user)->orderBy('name')->limit(100)->get();
        $deals = CrmDeal::visibleTo($user)->orderByDesc('id')->limit(100)->get();
        $leads = CrmLead::visibleTo($user)->whereNotIn('status', ['converted', 'lost'])->orderByDesc('id')->limit(100)->get();
        $owners = User::activeChoices(60, array_filter([$user->id, $ownerId]));

        return view('crm.activities.index', compact('activities', 'summary', 'bucket', 'accounts', 'deals', 'leads', 'owners'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'        => 'required|in:' . implode(',', array_keys(CrmActivity::TYPES)),
            'subject'     => 'required|string|max:220',
            'description' => 'nullable|string|max:2000',
            'status'      => 'nullable|in:planned,completed',
            'outcome'     => 'nullable|string|max:255',
            'due_at'      => 'nullable|date',
            'priority'    => 'nullable|in:normal,high,urgent',
            'lead_id'     => 'nullable|exists:crm_leads,id',
            'account_id'  => 'nullable|exists:crm_accounts,id',
            'deal_id'     => 'nullable|exists:crm_deals,id',
            'ticket_id'   => 'nullable|exists:crm_tickets,id',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $user = $request->user();
        if (!empty($data['lead_id'])) {
            abort_unless(CrmLead::findOrFail($data['lead_id'])->isAccessibleBy($user), 403);
        }
        if (!empty($data['account_id'])) {
            abort_unless(CrmAccount::findOrFail($data['account_id'])->isAccessibleBy($user), 403);
        }
        if (!empty($data['deal_id'])) {
            abort_unless(CrmDeal::findOrFail($data['deal_id'])->isAccessibleBy($user), 403);
        }
        if (!empty($data['ticket_id'])) {
            abort_unless(CrmTicket::findOrFail($data['ticket_id'])->isAccessibleBy($user), 403);
        }

        $status = $data['status'] ?? ($data['type'] === 'note' ? 'completed' : 'planned');

        $activity = CrmActivity::create([
            'type'         => $data['type'],
            'subject'      => $data['subject'],
            'description'  => $data['description'] ?? null,
            'outcome'      => $data['outcome'] ?? null,
            'status'       => $status,
            'due_at'       => $data['due_at'] ?? now(),
            'completed_at' => $status === 'completed' ? now() : null,
            'priority'     => $data['priority'] ?? 'normal',
            'lead_id'      => $data['lead_id'] ?? null,
            'account_id'   => $data['account_id'] ?? null,
            'deal_id'      => $data['deal_id'] ?? null,
            'ticket_id'    => $data['ticket_id'] ?? null,
            'assigned_to'  => $data['assigned_to'] ?? $request->user()->id,
            'created_by'   => $request->user()->id,
        ]);

        if ($activity->deal_id) {
            CrmDeal::where('id', $activity->deal_id)->update(['last_activity_at' => now()]);
        }

        ActivityLog::record('crm_activity_saved', null, ['name' => $activity->subject]);

        return back()->with('success', __('تم تسجيل المتابعة بنجاح'));
    }

    public function complete(Request $request, CrmActivity $activity)
    {
        abort_unless($activity->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل المتابعة دي.'));

        $data = $request->validate([
            'outcome'          => 'nullable|string|max:255',
            'next_subject'     => 'nullable|string|max:220',
            'next_due_at'      => 'nullable|date',
            'next_type'        => 'nullable|in:' . implode(',', array_keys(CrmActivity::TYPES)),
        ]);

        $activity->update([
            'status'       => 'completed',
            'completed_at' => now(),
            'outcome'      => filled($data['outcome'] ?? null) ? $data['outcome'] : $activity->outcome,
        ]);

        if ($activity->deal_id) {
            CrmDeal::where('id', $activity->deal_id)->update(['last_activity_at' => now()]);
        }

        if (filled($data['next_subject'] ?? null)) {
            CrmActivity::create([
                'type'        => $data['next_type'] ?? $activity->type,
                'subject'     => $data['next_subject'],
                'status'      => 'planned',
                'due_at'      => $data['next_due_at'] ?? now()->addDays(2),
                'priority'    => $activity->priority,
                'lead_id'     => $activity->lead_id,
                'account_id'  => $activity->account_id,
                'deal_id'     => $activity->deal_id,
                'ticket_id'   => $activity->ticket_id,
                'assigned_to' => $activity->assigned_to ?? $request->user()->id,
                'created_by'  => $request->user()->id,
            ]);
        }

        return back()->with('success', __('تم إكمال المتابعة بنجاح'));
    }

    public function destroy(Request $request, CrmActivity $activity)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || (int) $activity->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف المتابعة دي.'));

        $activity->delete();
        return back()->with('success', __('تم حذف المتابعة'));
    }
}
