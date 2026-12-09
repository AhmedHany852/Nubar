<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Services\TreasuryFieldValidator;
use Illuminate\Http\Request;

/**
 * Displays the ERP treasury ledger with running balances, sheet selection, and multi-field filtering.
 */
class TreasuryController extends Controller
{
    public function index(Request $request, TreasuryFieldValidator $validator)
    {
        $sheets = TreasurySheet::orderByDesc('id')->get();
        $sheetId = $request->query('sheet_id');
        $activeSheet = $sheetId
            ? $sheets->firstWhere('id', (int) $sheetId)
            : $sheets->first();

        $baseQuery = TreasuryLine::query()
            ->with(['attachments', 'creator', 'nubarParty', 'clientParty', 'accountOption', 'paymentMethod'])
            ->when($activeSheet, fn ($q) => $q->where('sheet_id', $activeSheet->id))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('entry_date', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('entry_date', '<=', $request->query('date_to')))
            ->when($request->filled('nubar_party_id'), fn ($q) => $q->where('nubar_party_id', $request->query('nubar_party_id')))
            ->when($request->filled('client_party_id'), fn ($q) => $q->where('client_party_id', $request->query('client_party_id')))
            ->when($request->filled('account_name_id'), fn ($q) => $q->where('account_name_id', $request->query('account_name_id')))
            ->when($request->filled('payment_method_id'), fn ($q) => $q->where('payment_method_id', $request->query('payment_method_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes(trim((string) $request->query('q')), '%_\\') . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('sector', 'like', $term)
                        ->orWhere('management', 'like', $term)
                        ->orWhere('department', 'like', $term)
                        ->orWhere('responsible_name', 'like', $term)
                        ->orWhere('executor_name', 'like', $term)
                        ->orWhere('receiver_name', 'like', $term)
                        ->orWhere('document_number', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            });

        $totalsRow = (clone $baseQuery)
            ->selectRaw('COALESCE(SUM(incoming_amount), 0) as total_in, COALESCE(SUM(outgoing_amount), 0) as total_out, COUNT(*) as total_count')
            ->first();

        $opening = $activeSheet ? (float) $activeSheet->opening_balance : 0.0;
        $totalIn = (float) ($totalsRow->total_in ?? 0);
        $totalOut = (float) ($totalsRow->total_out ?? 0);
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

        return view('treasury.index', [
            'sheets'            => $sheets,
            'activeSheet'       => $activeSheet,
            'lines'             => $lines,
            'options'           => $validator->activeOptionsByCategory(),
            'totalIn'           => $totalIn,
            'totalOut'          => $totalOut,
            'openingBalance'    => $opening,
            'netBalance'        => $netBalance,
            'allowedExtensions' => implode(',', array_map(fn ($e) => '.' . $e, TreasuryAttachment::ALLOWED_EXTENSIONS)),
        ]);
    }

    public function storeSheet(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'title'           => 'required|string|max:150',
            'title_en'        => 'nullable|string|max:150',
            'opening_balance' => 'required|numeric|min:-999999999999.99|max:999999999999.99',
            'currency'        => 'required|string|max:20',
        ]);

        $sheet = TreasurySheet::create([
            'title'           => trim($data['title']),
            'title_en'        => filled($data['title_en'] ?? null) ? trim($data['title_en']) : null,
            'opening_balance' => $data['opening_balance'],
            'currency'        => strtoupper($data['currency']),
            'status'          => 'open',
            'created_by'      => $request->user()->id,
        ]);

        return redirect()->route('treasury.index', ['sheet_id' => $sheet->id])
            ->with('success', __('تم إنشاء دفتر الخزنة'));
    }

    public function updateSheet(Request $request, TreasurySheet $sheet)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'title'           => 'required|string|max:150',
            'title_en'        => 'nullable|string|max:150',
            'opening_balance' => 'required|numeric|min:-999999999999.99|max:999999999999.99',
            'currency'        => 'required|string|max:20',
        ]);

        $sheet->update([
            'title'           => trim($data['title']),
            'title_en'        => filled($data['title_en'] ?? null) ? trim($data['title_en']) : null,
            'opening_balance' => $data['opening_balance'],
            'currency'        => strtoupper($data['currency']),
        ]);

        ActivityLog::record('treasury_option_saved', $sheet);
        return back()->with('success', __('تم تحديث بيانات دفتر الخزنة'));
    }
}
