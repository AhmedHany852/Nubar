<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmAccount;
use App\Models\CrmDeal;
use App\Models\CrmProduct;
use App\Models\CrmQuote;
use App\Models\CrmQuoteItem;
use App\Models\Setting;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CrmQuoteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = $request->query('status');
        $quotes = CrmQuote::visibleTo($user)->with(['account', 'deal', 'owner'])
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $accounts = CrmAccount::visibleTo($user)->orderBy('name')->limit(100)->get();
        $deals = CrmDeal::visibleTo($user)->with('account')->latest('id')->limit(100)->get();
        $products = CrmProduct::where('is_active', true)->orderBy('name')->get();
        $crmConfig = Setting::crmConfig();

        return view('crm.quotes.index', compact('quotes', 'accounts', 'deals', 'products', 'crmConfig'));
    }

    public function show(Request $request, CrmQuote $quote)
    {
        abort_unless($quote->isAccessibleBy($request->user()), 403, __('مش مسموحلك تشوف عرض السعر ده.'));

        $quote->load(['account', 'contact', 'deal', 'owner', 'items.product', 'treasuryLine']);
        $sheets = $request->user()->canAccessTreasury() ? TreasurySheet::orderBy('id')->get() : collect();

        return view('crm.quotes.show', compact('quote', 'sheets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'account_id'              => 'required|exists:crm_accounts,id',
            'deal_id'                 => 'nullable|exists:crm_deals,id',
            'quote_date'              => 'required|date',
            'valid_until'             => 'nullable|date|after_or_equal:quote_date',
            'currency'                => 'nullable|string|max:12',
            'discount_amount'         => 'nullable|numeric|min:0|max:999999999.99',
            'terms'                   => 'nullable|string|max:2000',
            'notes'                   => 'nullable|string|max:2000',
            'items'                   => 'required|array|min:1',
            'items.*.product_id'      => 'nullable|exists:crm_products,id',
            'items.*.item_name'       => 'required|string|max:200',
            'items.*.description'     => 'nullable|string|max:500',
            'items.*.qty'             => 'required|numeric|min:0.01|max:999999',
            'items.*.unit_price'      => 'required|numeric|min:0|max:999999999.99',
            'items.*.discount_pct'    => 'nullable|numeric|min:0|max:100',
            'items.*.tax_pct'         => 'nullable|numeric|min:0|max:100',
        ]);

        $user = $request->user();
        $acc = CrmAccount::findOrFail($data['account_id']);
        abort_unless($acc->isAccessibleBy($user), 403);
        if (!empty($data['deal_id'])) {
            $dealCheck = CrmDeal::findOrFail($data['deal_id']);
            abort_unless($dealCheck->isAccessibleBy($user), 403);
        }

        $crmConfig = Setting::crmConfig();

        $quote = DB::transaction(function () use ($request, $data, $crmConfig) {
            $subtotal = 0.0;
            $taxTotal = 0.0;
            $computedItems = [];

            foreach ($data['items'] as $idx => $row) {
                $qty = round((float) $row['qty'], 2);
                $price = round((float) $row['unit_price'], 2);
                $discPct = min(100.0, max(0.0, (float) ($row['discount_pct'] ?? 0)));
                $taxPct = min(100.0, max(0.0, (float) ($row['tax_pct'] ?? $crmConfig['default_tax_pct'])));

                $lineNet = round($qty * $price * (1 - $discPct / 100.0), 2);
                $lineTax = round($lineNet * ($taxPct / 100.0), 2);
                $lineTotal = round($lineNet + $lineTax, 2);

                $subtotal += $lineNet;
                $taxTotal += $lineTax;

                $computedItems[] = [
                    'product_id'   => $row['product_id'] ?: null,
                    'item_name'    => $row['item_name'],
                    'description'  => $row['description'] ?? null,
                    'qty'          => $qty,
                    'unit_price'   => $price,
                    'discount_pct' => $discPct,
                    'tax_pct'      => $taxPct,
                    'line_total'   => $lineTotal,
                    'sort_order'   => $idx + 1,
                ];
            }

            $extraDiscount = round((float) ($data['discount_amount'] ?? 0), 2);
            $grandTotal = round(max(0.0, $subtotal + $taxTotal - $extraDiscount), 2);

            $quote = CrmQuote::create([
                'quote_number'    => CrmQuote::nextNumber(),
                'deal_id'         => $data['deal_id'] ?? null,
                'account_id'      => $data['account_id'],
                'quote_date'      => $data['quote_date'],
                'valid_until'     => $data['valid_until'] ?? null,
                'status'          => 'draft',
                'currency'        => strtoupper((string) ($data['currency'] ?? $crmConfig['default_currency'])),
                'subtotal'        => round($subtotal, 2),
                'discount_amount' => $extraDiscount,
                'tax_amount'      => round($taxTotal, 2),
                'total_amount'    => $grandTotal,
                'terms'           => $data['terms'] ?? $crmConfig['quote_terms'],
                'notes'           => $data['notes'] ?? null,
                'owner_id'        => $request->user()->id,
                'created_by'      => $request->user()->id,
            ]);

            foreach ($computedItems as $ci) {
                $ci['quote_id'] = $quote->id;
                CrmQuoteItem::create($ci);
            }

            if ($quote->deal_id) {
                $deal = CrmDeal::find($quote->deal_id);
                if ($deal) {
                    $deal->update([
                        'amount'           => $grandTotal,
                        'last_activity_at' => now(),
                    ]);
                }
            }

            return $quote;
        });

        ActivityLog::record('crm_quote_saved', null, ['name' => $quote->quote_number]);

        return redirect()->route('crm.quotes.show', $quote)
            ->with('success', __('تم إنشاء عرض السعر بنجاح'));
    }

    public function updateStatus(Request $request, CrmQuote $quote)
    {
        abort_unless($quote->isAccessibleBy($request->user()), 403, __('مش مسموحلك تعدل عرض السعر ده.'));

        $data = $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(CrmQuote::STATUSES)),
        ]);

        $quote->update(['status' => $data['status']]);
        ActivityLog::record('crm_quote_saved', null, ['name' => $quote->quote_number . ' (' . $data['status'] . ')']);

        return back()->with('success', __('تم تحديث حالة عرض السعر'));
    }

    public function postToTreasury(Request $request, CrmQuote $quote)
    {
        abort_unless($quote->isAccessibleBy($request->user()), 403, __('مش مسموحلك تحصل عرض السعر ده.'));
        abort_unless($request->user()->canAccessTreasury(), 403);
        abort_if($quote->treasury_line_id !== null, 422, __('تم تحصيل عرض السعر بالخزنة مسبقاً.'));

        $data = $request->validate([
            'treasury_sheet_id' => 'required|exists:treasury_sheets,id',
            'entry_date'        => 'required|date',
        ]);

        DB::transaction(function () use ($request, $quote, $data) {
            $line = TreasuryLine::create([
                'sheet_id'             => $data['treasury_sheet_id'],
                'entry_date'           => $data['entry_date'],
                'sector'               => __('المبيعات والعملاء CRM'),
                'management'           => __('إدارة المبيعات'),
                'department'           => __('عروض الأسعار والفواتير'),
                'responsible_name'     => $quote->owner?->name ?? $request->user()->name,
                'executor_name'        => $request->user()->name,
                'receiver_name'        => __('خزنة الشركة'),
                'document_number'      => $quote->quote_number,
                'incoming_amount'      => $quote->total_amount,
                'outgoing_amount'      => 0,
                'nubar_party_label'    => __('إدارة المبيعات CRM'),
                'client_party_label'   => $quote->account?->display_name ?? $quote->quote_number,
                'account_name_label'   => __('تحصيل عرض سعر') . ': ' . $quote->quote_number,
                'payment_method_label' => __('تحصيل CRM'),
                'notes'                => $quote->notes ?: $quote->quote_number,
                'created_by'           => $request->user()->id,
            ]);

            $quote->update([
                'status'           => 'accepted',
                'treasury_line_id' => $line->id,
            ]);
        });

        ActivityLog::record('crm_deal_treasury', null, ['name' => $quote->quote_number]);

        return back()->with('success', __('تم تحصيل قيمة عرض السعر وترحيلها للخزنة بنجاح'));
    }

    public function destroy(Request $request, CrmQuote $quote)
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || (int) $quote->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف عرض السعر ده.'));

        $quote->delete();
        return redirect()->route('crm.quotes.index')->with('success', __('تم حذف عرض السعر'));
    }
}
