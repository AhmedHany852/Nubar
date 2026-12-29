<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryCustody;
use App\Models\TreasuryLine;
use App\Models\TreasuryOption;
use App\Models\TreasurySheet;
use App\Models\User;
use App\Services\TreasuryFieldValidator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Displays the ERP treasury ledger with running balances, sheet selection, and multi-field filtering.
 */
class TreasuryController extends Controller
{
    public function index(Request $request, TreasuryFieldValidator $validator)
    {
        $sheets = TreasurySheet::with(['parentSheet', 'custodian'])
            ->orderByRaw("CASE WHEN sheet_type = 'main' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
        $sheetId = $request->query('sheet_id');
        $activeSheet = $sheetId
            ? $sheets->firstWhere('id', (int) $sheetId)
            : $sheets->first();

        $baseQuery = TreasuryLine::query()
            ->with(['attachments', 'creator', 'nubarParty', 'clientParty', 'accountOption', 'paymentMethod', 'custody'])
            ->when($activeSheet, fn ($q) => $q->where('sheet_id', $activeSheet->id))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('entry_date', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('entry_date', '<=', $request->query('date_to')))
            ->when($request->filled('routing'), fn ($q) => $q->where('routing', $request->query('routing')))
            ->when($request->filled('sector'), fn ($q) => $q->where('sector', $request->query('sector')))
            ->when($request->filled('management'), fn ($q) => $q->where('management', $request->query('management')))
            ->when($request->filled('department'), fn ($q) => $q->where('department', $request->query('department')))
            ->when($request->filled('expense_item'), fn ($q) => $q->where('expense_item', $request->query('expense_item')))
            ->when(in_array($request->query('invoice_status'), [TreasuryLine::INVOICE_APPROVED, TreasuryLine::INVOICE_UNAPPROVED], true), fn ($q) => $q->where('invoice_status', $request->query('invoice_status')))
            ->when($request->filled('nubar_party_id'), fn ($q) => $q->where('nubar_party_id', $request->query('nubar_party_id')))
            ->when($request->filled('client_party_id'), fn ($q) => $q->where('client_party_id', $request->query('client_party_id')))
            ->when($request->filled('account_name_id'), fn ($q) => $q->where('account_name_id', $request->query('account_name_id')))
            ->when($request->filled('payment_method_id'), fn ($q) => $q->where('payment_method_id', $request->query('payment_method_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes(trim((string) $request->query('q')), '%_\\') . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('routing', 'like', $term)
                        ->orWhere('statement', 'like', $term)
                        ->orWhere('sector', 'like', $term)
                        ->orWhere('management', 'like', $term)
                        ->orWhere('department', 'like', $term)
                        ->orWhere('expense_item', 'like', $term)
                        ->orWhere('responsible_name', 'like', $term)
                        ->orWhere('executor_name', 'like', $term)
                        ->orWhere('receiver_name', 'like', $term)
                        ->orWhere('extra_details', 'like', $term)
                        ->orWhere('document_number', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            });

        $totalsRow = (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(incoming_amount), 0) as total_in, COALESCE(SUM(outgoing_amount), 0) as total_out, COALESCE(SUM(approved_amount), 0) as total_approved, COALESCE(SUM(unapproved_amount), 0) as total_unapproved, COUNT(*) as total_count')
            ->first();

        $opening = $activeSheet ? (float) $activeSheet->opening_balance : 0.0;
        $totalIn = (float) ($totalsRow->total_in ?? 0);
        $totalOut = (float) ($totalsRow->total_out ?? 0);
        $totalApprovedAmount = (float) ($totalsRow->total_approved ?? 0);
        $totalUnapprovedAmount = (float) ($totalsRow->total_unapproved ?? 0);
        $netBalance = $opening + $totalIn - $totalOut;

        $lines = $baseQuery->orderBy('entry_date')->orderBy('id')->paginate(50)->withQueryString();

        $running = $opening;
        if ($lines->currentPage() > 1) {
            $priorIds = (clone $baseQuery)->orderBy('entry_date')->orderBy('id')
                ->limit(($lines->currentPage() - 1) * $lines->perPage())
                ->pluck('id');
            $priorSum = TreasuryLine::whereIn('id', $priorIds)
                ->selectRaw('COALESCE(SUM(incoming_amount - outgoing_amount), 0) as delta')
                ->value('delta');
            $running += (float) $priorSum;
        }

        foreach ($lines as $line) {
            $running += (float) $line->incoming_amount - (float) $line->outgoing_amount;
            $line->running_balance = $running;
        }

        $invoiceBreakdownRows = (clone $baseQuery)
            ->selectRaw("COALESCE(invoice_status, 'approved') as inv_status, COUNT(*) as cnt, COALESCE(SUM(incoming_amount), 0) as total_in, COALESCE(SUM(outgoing_amount), 0) as total_out")
            ->groupBy('inv_status')
            ->get()
            ->keyBy('inv_status');

        $invoiceStats = [
            'approved_count'   => (int) ($invoiceBreakdownRows->get(TreasuryLine::INVOICE_APPROVED)?->cnt ?? 0),
            'approved_in'      => (float) ($invoiceBreakdownRows->get(TreasuryLine::INVOICE_APPROVED)?->total_in ?? 0),
            'approved_out'     => (float) ($invoiceBreakdownRows->get(TreasuryLine::INVOICE_APPROVED)?->total_out ?? 0),
            'unapproved_count' => (int) ($invoiceBreakdownRows->get(TreasuryLine::INVOICE_UNAPPROVED)?->cnt ?? 0),
            'unapproved_in'    => (float) ($invoiceBreakdownRows->get(TreasuryLine::INVOICE_UNAPPROVED)?->total_in ?? 0),
            'unapproved_out'   => (float) ($invoiceBreakdownRows->get(TreasuryLine::INVOICE_UNAPPROVED)?->total_out ?? 0),
        ];

        $sectors = TreasuryOption::active()
            ->where('category', 'sector')
            ->pluck('label')
            ->merge(TreasuryLine::query()->whereNotNull('sector')->where('sector', '!=', '')->distinct()->pluck('sector'))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $managements = TreasuryOption::active()
            ->where('category', 'management')
            ->pluck('label')
            ->merge(
                TreasuryLine::query()
                    ->when($request->filled('sector'), fn ($q) => $q->where('sector', $request->query('sector')))
                    ->whereNotNull('management')
                    ->where('management', '!=', '')
                    ->distinct()
                    ->pluck('management')
            )
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $departments = TreasuryOption::active()
            ->where('category', 'department')
            ->pluck('label')
            ->merge(
                TreasuryLine::query()
                    ->whereNotNull('department')
                    ->where('department', '!=', '')
                    ->distinct()
                    ->pluck('department')
            )
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $routings = TreasuryOption::active()
            ->where('category', 'routing')
            ->pluck('label')
            ->merge(TreasuryLine::query()->whereNotNull('routing')->where('routing', '!=', '')->distinct()->pluck('routing'))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $expenseItems = TreasuryOption::active()
            ->where('category', 'expense_item')
            ->pluck('label')
            ->merge(TreasuryLine::query()->whereNotNull('expense_item')->where('expense_item', '!=', '')->distinct()->pluck('expense_item'))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $openCustodiesTotal = $activeSheet
            ? (float) TreasuryCustody::where('source_sheet_id', $activeSheet->id)->where('remaining_amount', '>', 0)->sum('remaining_amount')
            : 0.0;

        return view('treasury.index', [
            'sheets'                => $sheets,
            'mainSheets'            => $sheets->where('sheet_type', '!=', TreasurySheet::TYPE_SUB)->values(),
            'users'                 => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'activeSheet'           => $activeSheet,
            'lines'                 => $lines,
            'options'               => $validator->activeOptionsByCategory(),
            'routings'              => $routings,
            'sectors'               => $sectors,
            'managements'           => $managements,
            'departments'           => $departments,
            'expenseItems'          => $expenseItems,
            'invoiceStats'          => $invoiceStats,
            'totalIn'               => $totalIn,
            'totalOut'              => $totalOut,
            'totalApprovedAmount'   => $totalApprovedAmount,
            'totalUnapprovedAmount' => $totalUnapprovedAmount,
            'openingBalance'        => $opening,
            'netBalance'            => $netBalance,
            'openCustodiesTotal'    => $openCustodiesTotal,
            'allowedExtensions'     => implode(',', array_map(fn ($e) => '.' . $e, TreasuryAttachment::ALLOWED_EXTENSIONS)),
        ]);
    }

    public function quickOption(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(TreasuryOption::CATEGORIES))],
            'label'    => 'required|string|max:150',
        ]);

        $label = trim($data['label']);
        $opt = TreasuryOption::where('category', $data['category'])
            ->whereRaw('LOWER(TRIM(label)) = ?', [mb_strtolower($label, 'UTF-8')])
            ->first();

        if ($opt) {
            if (!$opt->is_active) {
                $opt->update(['is_active' => true]);
            }
        } else {
            $opt = TreasuryOption::create([
                'category'   => $data['category'],
                'label'      => $label,
                'sort_order' => 0,
                'is_active'  => true,
            ]);
            ActivityLog::record('treasury_option_saved', $opt, ['label' => $opt->label]);
        }

        return response()->json([
            'id'        => $opt->id,
            'label'     => $opt->display_label,
            'raw_label' => $opt->label,
        ]);
    }

    public function quickSheet(Request $request)
    {
        $user = $request->user();
        abort_unless(
            $user->canAccessTreasury()
            || $user->hasAnyPermission(['hr.payroll', 'crm.deals', 'crm.quotes']),
            403
        );

        $data = $request->validate([
            'title'      => 'required|string|max:150',
            'sheet_type' => ['nullable', Rule::in([TreasurySheet::TYPE_MAIN, TreasurySheet::TYPE_SUB])],
        ]);

        $title = trim($data['title']);
        $type = $data['sheet_type'] ?? TreasurySheet::TYPE_MAIN;
        $sheet = TreasurySheet::whereRaw('LOWER(TRIM(title)) = ?', [mb_strtolower($title, 'UTF-8')])->first();

        if (!$sheet) {
            $sheet = TreasurySheet::create([
                'title'           => $title,
                'sheet_type'      => $type,
                'opening_balance' => 0,
                'currency'        => 'EGP',
                'status'          => 'open',
                'created_by'      => $user->id,
            ]);
            ActivityLog::record('treasury_option_saved', $sheet);
        }

        return response()->json([
            'id'    => $sheet->id,
            'label' => $sheet->display_title . ' (' . $sheet->typeLabel() . ')',
        ]);
    }

    public function storeSheet(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->hasPermission('treasury.settings'), 403);

        $data = $request->validate([
            'title'                => 'required|string|max:150',
            'title_en'             => 'nullable|string|max:150',
            'sheet_type'           => ['nullable', Rule::in([TreasurySheet::TYPE_MAIN, TreasurySheet::TYPE_SUB])],
            'parent_sheet_id'      => 'nullable|exists:treasury_sheets,id',
            'custodian_user_id'    => 'nullable|exists:users,id',
            'sector'               => 'nullable|string|max:150',
            'sector_head_user_id'  => 'nullable|exists:users,id',
            'sector_head_name'     => 'nullable|string|max:150',
            'sector_managers_text' => 'nullable|string|max:500',
            'opening_balance'      => 'required|numeric|min:-999999999999.99|max:999999999999.99',
            'currency'             => 'required|string|max:20',
        ]);

        $type = $data['sheet_type'] ?? TreasurySheet::TYPE_MAIN;
        $sector = filled($data['sector'] ?? null) ? trim((string) $data['sector']) : null;
        $headUserId = $data['sector_head_user_id'] ?? null;
        $headName = filled($data['sector_head_name'] ?? null) ? trim((string) $data['sector_head_name']) : null;
        if ($headUserId && !$headName) {
            $u = \App\Models\User::with('hrEmployee')->find($headUserId);
            $headName = $u ? $u->display_label_with_title : null;
        }
        $managers = \App\Models\TreasurySectorLeader::parseNamesList($data['sector_managers_text'] ?? null);

        $sheet = TreasurySheet::create([
            'title'                   => trim($data['title']),
            'title_en'                => filled($data['title_en'] ?? null) ? trim($data['title_en']) : null,
            'sheet_type'              => $type,
            'parent_sheet_id'         => $type === TreasurySheet::TYPE_SUB ? ($data['parent_sheet_id'] ?? null) : null,
            'custodian_user_id'       => $data['custodian_user_id'] ?? null,
            'sector'                  => $sector,
            'sector_head_user_id'     => $headUserId,
            'sector_head_name'        => $headName,
            'sector_managers'         => $managers ?: null,
            'opening_balance'         => $data['opening_balance'],
            'currency'                => strtoupper($data['currency']),
            'status'                  => 'open',
            'created_by'              => $request->user()->id,
        ]);

        return redirect()->route('treasury.index', ['sheet_id' => $sheet->id])
            ->with('success', __('تم إنشاء دفتر الخزنة'));
    }

    public function updateSheet(Request $request, TreasurySheet $sheet)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->hasPermission('treasury.settings'), 403);

        $data = $request->validate([
            'title'                => 'required|string|max:150',
            'title_en'             => 'nullable|string|max:150',
            'sheet_type'           => ['nullable', Rule::in([TreasurySheet::TYPE_MAIN, TreasurySheet::TYPE_SUB])],
            'parent_sheet_id'      => ['nullable', 'exists:treasury_sheets,id', Rule::notIn([$sheet->id])],
            'custodian_user_id'    => 'nullable|exists:users,id',
            'sector'               => 'nullable|string|max:150',
            'sector_head_user_id'  => 'nullable|exists:users,id',
            'sector_head_name'     => 'nullable|string|max:150',
            'sector_managers_text' => 'nullable|string|max:500',
            'opening_balance'      => 'required|numeric|min:-999999999999.99|max:999999999999.99',
            'currency'             => 'required|string|max:20',
        ]);

        $type = $data['sheet_type'] ?? $sheet->sheet_type ?? TreasurySheet::TYPE_MAIN;
        $sector = $request->has('sector')
            ? (filled($data['sector'] ?? null) ? trim((string) $data['sector']) : null)
            : $sheet->sector;

        $headUserId = $request->has('sector_head_user_id') ? ($data['sector_head_user_id'] ?? null) : $sheet->sector_head_user_id;
        $headName = $request->has('sector_head_name')
            ? (filled($data['sector_head_name'] ?? null) ? trim((string) $data['sector_head_name']) : null)
            : $sheet->sector_head_name;
        if ($request->has('sector_head_user_id') && $headUserId && !$headName) {
            $u = \App\Models\User::with('hrEmployee')->find($headUserId);
            $headName = $u ? $u->display_label_with_title : null;
        }
        $managers = $request->has('sector_managers_text')
            ? (\App\Models\TreasurySectorLeader::parseNamesList($data['sector_managers_text'] ?? null) ?: null)
            : $sheet->sector_managers;

        $sheet->update([
            'title'               => trim($data['title']),
            'title_en'            => filled($data['title_en'] ?? null) ? trim($data['title_en']) : null,
            'sheet_type'          => $type,
            'parent_sheet_id'     => $type === TreasurySheet::TYPE_SUB ? ($data['parent_sheet_id'] ?? null) : null,
            'custodian_user_id'   => $data['custodian_user_id'] ?? null,
            'sector'              => $sector,
            'sector_head_user_id' => $headUserId,
            'sector_head_name'    => $headName,
            'sector_managers'     => $managers,
            'opening_balance'     => $data['opening_balance'],
            'currency'            => strtoupper($data['currency']),
        ]);

        ActivityLog::record('treasury_option_saved', $sheet);
        return back()->with('success', __('تم تحديث بيانات دفتر الخزنة'));
    }
}
