<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmDeal;
use App\Models\CrmTicket;
use App\Models\User;
use Illuminate\Http\Request;

class CrmTicketController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status');
        $priority = $request->query('priority');
        $q = trim((string) $request->query('q', ''));

        $tickets = CrmTicket::visibleTo($user)->with(['account', 'deal', 'assignee'])
            ->when(filled($status), fn ($qry) => $qry->where('status', $status))
            ->when(filled($priority), fn ($qry) => $qry->where('priority', $priority))
            ->when($q !== '', fn ($qry) => $qry->where(function ($sub) use ($q) {
                $sub->where('ticket_number', 'like', "%{$q}%")
                    ->orWhere('subject', 'like', "%{$q}%")
                    ->orWhereHas('account', fn ($a) => $a->where('name', 'like', "%{$q}%"));
            }))
            ->orderByRaw("case status when 'open' then 0 when 'in_progress' then 1 when 'waiting_customer' then 2 else 3 end")
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $nowStr = now()->toDateTimeString();
        $tktAgg = CrmTicket::visibleTo($user)->selectRaw("
            SUM(CASE WHEN status IN ('open', 'in_progress', 'waiting_customer') THEN 1 ELSE 0 END) as open_cnt,
            SUM(CASE WHEN priority = 'urgent' AND status NOT IN ('resolved', 'closed') THEN 1 ELSE 0 END) as urgent_cnt,
            SUM(CASE WHEN sla_due_at IS NOT NULL AND sla_due_at < ? AND status NOT IN ('resolved', 'closed') THEN 1 ELSE 0 END) as overdue_sla_cnt,
            SUM(CASE WHEN status IN ('resolved', 'closed') THEN 1 ELSE 0 END) as resolved_cnt
        ", [$nowStr])->first();

        $summary = [
            'open'        => (int) ($tktAgg->open_cnt ?? 0),
            'urgent'      => (int) ($tktAgg->urgent_cnt ?? 0),
            'overdue_sla' => (int) ($tktAgg->overdue_sla_cnt ?? 0),
            'resolved'    => (int) ($tktAgg->resolved_cnt ?? 0),
        ];

        $accounts = CrmAccount::visibleTo($user)->orderBy('name')->limit(100)->get();
        $deals = CrmDeal::visibleTo($user)->orderByDesc('id')->limit(100)->get();
        $owners = User::activeChoices(60, [$user->id]);

        return view('crm.tickets.index', compact('tickets', 'summary', 'accounts', 'deals', 'owners'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject'     => 'required|string|max:220',
            'description' => 'nullable|string|max:2000',
            'account_id'  => 'nullable|exists:crm_accounts,id',
            'deal_id'     => 'nullable|exists:crm_deals,id',
            'priority'    => 'required|in:' . implode(',', array_keys(CrmTicket::PRIORITIES)),
            'category'    => 'required|in:' . implode(',', array_keys(CrmTicket::CATEGORIES)),
            'sla_hours'   => 'nullable|integer|min:1|max:720',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $user = $request->user();
        if (!empty($data['account_id'])) {
            abort_unless(CrmAccount::findOrFail($data['account_id'])->isAccessibleBy($user), 403);
        }
        if (!empty($data['deal_id'])) {
            abort_unless(CrmDeal::findOrFail($data['deal_id'])->isAccessibleBy($user), 403);
        }

        $slaHours = (int) ($data['sla_hours'] ?? match ($data['priority']) {
            'urgent' => 4,
            'high'   => 12,
            'medium' => 24,
            default  => 48,
        });

        $ticket = CrmTicket::create([
            'ticket_number' => CrmTicket::nextNumber(),
            'subject'       => $data['subject'],
            'description'   => $data['description'] ?? null,
            'account_id'    => $data['account_id'] ?? null,
            'deal_id'       => $data['deal_id'] ?? null,
            'priority'      => $data['priority'],
            'status'        => 'open',
            'category'      => $data['category'],
            'sla_due_at'    => now()->addHours($slaHours),
            'assigned_to'   => $data['assigned_to'] ?? $request->user()->id,
            'created_by'    => $request->user()->id,
        ]);

        ActivityLog::record('crm_ticket_saved', null, ['name' => $ticket->ticket_number]);

        return back()->with('success', __('تم فتح تذكرة الدعم الفني بنجاح'));
    }

    public function updateStatus(Request $request, CrmTicket $ticket)
    {
        abort_unless($ticket->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل التذكرة دي.'));

        $data = $request->validate([
            'status'           => 'required|in:' . implode(',', array_keys(CrmTicket::STATUSES)),
            'resolution_notes' => 'nullable|string|max:2000',
            'assigned_to'      => 'nullable|exists:users,id',
        ]);

        $isResolved = in_array($data['status'], ['resolved', 'closed'], true);

        $ticket->update([
            'status'           => $data['status'],
            'resolution_notes' => filled($data['resolution_notes'] ?? null) ? $data['resolution_notes'] : $ticket->resolution_notes,
            'assigned_to'      => $data['assigned_to'] ?? $ticket->assigned_to,
            'resolved_at'      => $isResolved ? ($ticket->resolved_at ?? now()) : null,
        ]);

        ActivityLog::record('crm_ticket_saved', null, ['name' => $ticket->ticket_number]);

        return back()->with('success', __('تم تحديث حالة التذكرة'));
    }

    public function destroy(Request $request, CrmTicket $ticket)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || (int) $ticket->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف التذكرة دي.'));

        $ticket->delete();
        return back()->with('success', __('تم حذف التذكرة'));
    }
}
