<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\ImportBankDocument;
use App\Models\ImportShipment;
use App\Models\ImportShipmentAttachment;
use App\Models\ImportShipmentCost;
use App\Models\ImportShipmentItem;
use App\Models\ImportSupplier;
use App\Models\Setting;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportShipmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $viewMode = $request->query('view', 'kanban') === 'list' ? 'list' : 'kanban';
        $scope = $request->query('scope', 'all');
        $q = trim((string) $request->query('q', ''));
        $stage = $request->query('stage');
        $mode = $request->query('shipping_mode');
        $supplierId = $request->query('supplier_id');

        $paidFxSql = "COALESCE((SELECT SUM(CASE WHEN UPPER(c.currency) = UPPER(import_shipments.currency) THEN c.amount_fx ELSE c.amount_local / NULLIF(import_shipments.exchange_rate, 0) END) FROM import_shipment_costs c WHERE c.shipment_id = import_shipments.id AND c.cost_type = 'goods_payment'), 0)";

        $baseQuery = ImportShipment::query()
            ->when($scope === 'active', fn ($qry) => $qry->whereIn('stage', ImportShipment::ACTIVE_STAGES))
            ->when($scope === 'clearance', fn ($qry) => $qry->whereIn('stage', ['arrived_port', 'customs_clearance']))
            ->when($scope === 'delayed', fn ($qry) => $qry->whereNotIn('stage', ['received', 'cancelled'])
                ->whereNotNull('expected_arrival_date')
                ->whereDate('expected_arrival_date', '<', now()->toDateString())
                ->whereNull('actual_arrival_date'))
            ->when($scope === 'received', fn ($qry) => $qry->where('stage', 'received'))
            ->when($scope === 'unpaid', fn ($qry) => $qry->where('stage', '!=', 'cancelled')->whereRaw("{$paidFxSql} <= 0.009"))
            ->when($scope === 'partial', fn ($qry) => $qry->where('stage', '!=', 'cancelled')->whereRaw("{$paidFxSql} > 0.009 AND ({$paidFxSql} + 0.009) < goods_amount_fx"))
            ->when($scope === 'paid', fn ($qry) => $qry->where('stage', '!=', 'cancelled')->whereRaw("{$paidFxSql} > 0.009 AND ({$paidFxSql} + 0.009) >= goods_amount_fx"))
            ->when($q !== '', function ($qry) use ($q) {
                $term = '%' . addcslashes($q, '%_\\') . '%';
                $qry->where(function ($sub) use ($term) {
                    $sub->where('shipment_code', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhere('bl_number', 'like', $term)
                        ->orWhere('container_number', 'like', $term)
                        ->orWhere('customs_declaration_no', 'like', $term)
                        ->orWhere('acid_number', 'like', $term)
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', $term)->orWhere('name_en', 'like', $term));
                });
            })
            ->when(filled($stage), fn ($qry) => $qry->where('stage', $stage))
            ->when(filled($mode), fn ($qry) => $qry->where('shipping_mode', $mode))
            ->when(filled($supplierId), fn ($qry) => $qry->where('supplier_id', $supplierId));

        $listQuery = (clone $baseQuery)
            ->with(['supplier', 'assignee', 'folder', 'costs', 'bankDocuments'])
            ->withCount(['items', 'attachments', 'costs', 'bankDocuments'])
            ->latest('id');

        if ($viewMode === 'list') {
            $shipments = $listQuery->paginate(30)->withQueryString();
            $shipmentsByStage = collect();
        } else {
            $shipments = $listQuery->limit(250)->get();
            $shipmentsByStage = $shipments->groupBy('stage');
        }

        $todayStr = now()->toDateString();
        $agg = ImportShipment::selectRaw("
            COUNT(*) as total_count,
            SUM(CASE WHEN stage NOT IN ('received', 'cancelled') THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN stage = 'shipped' THEN 1 ELSE 0 END) as in_transit_count,
            SUM(CASE WHEN stage IN ('arrived_port', 'customs_clearance') THEN 1 ELSE 0 END) as clearance_count,
            SUM(CASE WHEN stage = 'received' THEN 1 ELSE 0 END) as received_count,
            SUM(CASE WHEN stage NOT IN ('received', 'cancelled') AND expected_arrival_date IS NOT NULL AND expected_arrival_date < ? AND actual_arrival_date IS NULL THEN 1 ELSE 0 END) as delayed_count,
            SUM(CASE WHEN stage != 'cancelled' AND {$paidFxSql} > 0.009 AND ({$paidFxSql} + 0.009) < goods_amount_fx THEN 1 ELSE 0 END) as partial_count,
            SUM(CASE WHEN stage != 'cancelled' AND {$paidFxSql} <= 0.009 THEN 1 ELSE 0 END) as unpaid_count,
            COALESCE(SUM(CASE WHEN stage != 'cancelled' THEN landed_cost_local ELSE 0 END), 0) as total_landed_local
        ", [$todayStr])->first();

        $summary = [
            'total_count'        => (int) ($agg->total_count ?? 0),
            'active_count'       => (int) ($agg->active_count ?? 0),
            'in_transit_count'   => (int) ($agg->in_transit_count ?? 0),
            'clearance_count'    => (int) ($agg->clearance_count ?? 0),
            'received_count'     => (int) ($agg->received_count ?? 0),
            'delayed_count'      => (int) ($agg->delayed_count ?? 0),
            'partial_count'      => (int) ($agg->partial_count ?? 0),
            'unpaid_count'       => (int) ($agg->unpaid_count ?? 0),
            'total_landed_local' => (float) ($agg->total_landed_local ?? 0),
        ];

        $kanbanStages = array_keys(array_diff_key(ImportShipment::STAGES, ['cancelled' => true]));
        $suppliers = ImportSupplier::where('is_active', true)->orderBy('name')->get();
        $users = User::activeChoices(60, [$user->id]);
        $folders = Folder::inModule(Folder::MODULE_IMPORTS)->orderBy('name')->get();
        if ($folders->isEmpty()) {
            $folders = Folder::whereNull('parent_id')->orderBy('name')->get();
        }
        $config = Setting::importsConfig();

        return view('imports.index', compact(
            'viewMode', 'scope', 'shipments', 'shipmentsByStage', 'kanbanStages',
            'summary', 'suppliers', 'users', 'folders', 'config'
        ));
    }

    public function store(Request $request)
    {
        $data = $this->validateShipment($request);
        $config = Setting::importsConfig();

        $exchangeRate = max(0.0001, (float) ($data['exchange_rate'] ?? $config['default_exchange_rate']));
        $goodsFx = (float) ($data['goods_amount_fx'] ?? 0);
        $freight = (float) ($data['freight_amount_local'] ?? 0);
        $insurance = (float) ($data['insurance_amount_local'] ?? 0);
        $customs = (float) ($data['customs_duty_amount'] ?? 0);
        $clearance = (float) ($data['clearance_fees_amount'] ?? 0);
        $inland = (float) ($data['inland_transport_amount'] ?? 0);
        $other = (float) ($data['other_costs_amount'] ?? 0);
        $landed = round(($goodsFx * $exchangeRate) + $freight + $insurance + $customs + $clearance + $inland + $other, 2);

        $shipment = ImportShipment::create([
            'shipment_code'           => ImportShipment::nextCode(),
            'title'                   => $data['title'],
            'brand_name'              => $data['brand_name'] ?? null,
            'cargo_category'          => $data['cargo_category'] ?? null,
            'supplier_id'             => $data['supplier_id'] ?? null,
            'folder_id'               => $data['folder_id'] ?? null,
            'stage'                   => $data['stage'] ?? 'contracted',
            'shipping_mode'           => $data['shipping_mode'] ?? 'sea',
            'incoterm'                => $data['incoterm'] ?? $config['default_incoterm'],
            'origin_country'          => $data['origin_country'] ?? null,
            'origin_port'             => $data['origin_port'] ?? null,
            'destination_port'        => $data['destination_port'] ?? $config['default_port'],
            'shipping_line'           => $data['shipping_line'] ?? null,
            'bl_number'               => $data['bl_number'] ?? null,
            'container_number'        => $data['container_number'] ?? null,
            'container_type'          => $data['container_type'] ?? null,
            'customs_declaration_no'  => $data['customs_declaration_no'] ?? null,
            'acid_number'             => $data['acid_number'] ?? null,
            'customs_broker'          => $data['customs_broker'] ?? null,
            'currency'                => strtoupper((string) ($data['currency'] ?? $config['default_currency'])),
            'exchange_rate'           => $exchangeRate,
            'goods_amount_fx'         => $goodsFx,
            'freight_amount_local'    => $freight,
            'insurance_amount_local'  => $insurance,
            'customs_duty_amount'     => $customs,
            'clearance_fees_amount'   => $clearance,
            'inland_transport_amount' => $inland,
            'other_costs_amount'      => $other,
            'landed_cost_local'       => $landed,
            'order_date'              => $data['order_date'] ?? now()->toDateString(),
            'etd_date'                => $data['etd_date'] ?? null,
            'expected_arrival_date'   => $data['expected_arrival_date'] ?? null,
            'actual_arrival_date'     => $data['actual_arrival_date'] ?? null,
            'customs_release_date'    => $data['customs_release_date'] ?? null,
            'received_date'           => $data['received_date'] ?? null,
            'assigned_to'             => $data['assigned_to'] ?? $request->user()->id,
            'notes'                   => $data['notes'] ?? null,
            'created_by'              => $request->user()->id,
        ]);

        ActivityLog::record('import_shipment_saved', null, ['name' => $shipment->shipment_code . ' - ' . $shipment->title]);

        return redirect()->route('imports.shipments.show', $shipment)
            ->with('success', __('تم إنشاء ملف الشحنة بنجاح'));
    }

    public function show(Request $request, ImportShipment $shipment)
    {
        $shipment->load([
            'supplier',
            'folder',
            'assignee',
            'creator',
            'items'         => fn ($q) => $q->orderBy('id'),
            'costs'         => fn ($q) => $q->with(['treasurySheet', 'treasuryLine', 'creator'])->latest('cost_date')->latest('id'),
            'attachments'   => fn ($q) => $q->with('uploader')->latest('id'),
            'bankDocuments' => fn ($q) => $q->with(['treasurySheet', 'creator'])->latest('id'),
        ]);

        $suppliers = ImportSupplier::where('is_active', true)->orderBy('name')->get();
        $users = User::activeChoices(60, array_filter([$request->user()->id, $shipment->assigned_to]));
        $folders = Folder::inModule(Folder::MODULE_IMPORTS)->orderBy('name')->get();
        if ($folders->isEmpty()) {
            $folders = Folder::whereNull('parent_id')->orderBy('name')->get();
        }
        $sheets = $request->user()->canAccessTreasury() ? TreasurySheet::orderBy('id')->get() : collect();
        $unlinkedBankDocs = $request->user()->hasPermission('imports.bank')
            ? ImportBankDocument::whereNull('shipment_id')->latest('id')->limit(60)->get()
            : collect();
        $config = Setting::importsConfig();

        $payment = $shipment->paymentSummary();
        $paidTotalLocal = $payment['paid_total_local'];
        $postedTreasuryLocal = $payment['posted_treasury_local'];

        return view('imports.show', compact(
            'shipment', 'suppliers', 'users', 'folders', 'sheets', 'unlinkedBankDocs', 'config', 'payment', 'paidTotalLocal', 'postedTreasuryLocal'
        ));
    }

    public function update(Request $request, ImportShipment $shipment)
    {
        $data = $this->validateShipment($request);

        $exchangeRate = max(0.0001, (float) ($data['exchange_rate'] ?? $shipment->exchange_rate));
        $goodsFx = (float) ($data['goods_amount_fx'] ?? $shipment->goods_amount_fx);
        $freight = (float) ($data['freight_amount_local'] ?? 0);
        $insurance = (float) ($data['insurance_amount_local'] ?? 0);
        $customs = (float) ($data['customs_duty_amount'] ?? 0);
        $clearance = (float) ($data['clearance_fees_amount'] ?? 0);
        $inland = (float) ($data['inland_transport_amount'] ?? 0);
        $other = (float) ($data['other_costs_amount'] ?? 0);

        $shipment->update([
            'title'                   => $data['title'],
            'brand_name'              => $data['brand_name'] ?? null,
            'cargo_category'          => $data['cargo_category'] ?? null,
            'supplier_id'             => $data['supplier_id'] ?? null,
            'folder_id'               => $data['folder_id'] ?? null,
            'stage'                   => $data['stage'] ?? $shipment->stage,
            'shipping_mode'           => $data['shipping_mode'] ?? $shipment->shipping_mode,
            'incoterm'                => $data['incoterm'] ?? $shipment->incoterm,
            'origin_country'          => $data['origin_country'] ?? null,
            'origin_port'             => $data['origin_port'] ?? null,
            'destination_port'        => $data['destination_port'] ?? null,
            'shipping_line'           => $data['shipping_line'] ?? null,
            'bl_number'               => $data['bl_number'] ?? null,
            'container_number'        => $data['container_number'] ?? null,
            'container_type'          => $data['container_type'] ?? null,
            'customs_declaration_no'  => $data['customs_declaration_no'] ?? null,
            'acid_number'             => $data['acid_number'] ?? null,
            'customs_broker'          => $data['customs_broker'] ?? null,
            'currency'                => strtoupper((string) ($data['currency'] ?? $shipment->currency)),
            'exchange_rate'           => $exchangeRate,
            'goods_amount_fx'         => $goodsFx,
            'freight_amount_local'    => $freight,
            'insurance_amount_local'  => $insurance,
            'customs_duty_amount'     => $customs,
            'clearance_fees_amount'   => $clearance,
            'inland_transport_amount' => $inland,
            'other_costs_amount'      => $other,
            'order_date'              => $data['order_date'] ?? null,
            'etd_date'                => $data['etd_date'] ?? null,
            'expected_arrival_date'   => $data['expected_arrival_date'] ?? null,
            'actual_arrival_date'     => $data['actual_arrival_date'] ?? null,
            'customs_release_date'    => $data['customs_release_date'] ?? null,
            'received_date'           => $data['received_date'] ?? null,
            'assigned_to'             => $data['assigned_to'] ?? null,
            'notes'                   => $data['notes'] ?? null,
        ]);

        $shipment->recalculateLandedCost(false);

        ActivityLog::record('import_shipment_saved', null, ['name' => $shipment->shipment_code . ' - ' . $shipment->title]);

        return back()->with('success', __('تم تحديث بيانات الشحنة وحساب التكلفة الإجمالية'));
    }

    public function moveStage(Request $request, ImportShipment $shipment)
    {
        $data = $request->validate([
            'stage' => 'required|in:' . implode(',', array_keys(ImportShipment::STAGES)),
        ]);

        $stage = $data['stage'];
        $updates = ['stage' => $stage];
        $today = now()->toDateString();

        if ($stage === 'arrived_port' && !$shipment->actual_arrival_date) {
            $updates['actual_arrival_date'] = $today;
        } elseif ($stage === 'released' && !$shipment->customs_release_date) {
            $updates['customs_release_date'] = $today;
        } elseif ($stage === 'received' && !$shipment->received_date) {
            $updates['received_date'] = $today;
        }

        $shipment->update($updates);

        ActivityLog::record('import_stage_changed', null, [
            'name' => $shipment->shipment_code . ' -> ' . __(ImportShipment::STAGES[$stage] ?? $stage),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'stage' => $stage]);
        }

        return back()->with('success', __('تم تحديث مرحلة الشحنة إلى: :stage', [
            'stage' => __(ImportShipment::STAGES[$stage] ?? $stage),
        ]));
    }

    public function destroy(Request $request, ImportShipment $shipment)
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || (int) $shipment->created_by === (int) $user->id, 403, __('مش مسموحلك تحذف الشحنة دي.'));

        $shipment->delete();

        return redirect()->route('imports.shipments.index')->with('success', __('تم حذف الشحنة'));
    }

    public function storeItem(Request $request, ImportShipment $shipment)
    {
        $data = $request->validate([
            'item_name'     => 'required|string|max:200',
            'sku'           => 'nullable|string|max:80',
            'hs_code'       => 'nullable|string|max:60',
            'quantity'      => 'required|numeric|min:0.001|max:99999999',
            'unit'          => 'nullable|string|max:40',
            'unit_price_fx' => 'required|numeric|min:0|max:99999999',
            'weight_kg'     => 'nullable|numeric|min:0|max:99999999',
            'notes'         => 'nullable|string|max:255',
        ]);

        $qty = (float) $data['quantity'];
        $price = (float) $data['unit_price_fx'];
        $totalFx = round($qty * $price, 2);

        ImportShipmentItem::create([
            'shipment_id'   => $shipment->id,
            'item_name'     => $data['item_name'],
            'sku'           => $data['sku'] ?? null,
            'hs_code'       => $data['hs_code'] ?? null,
            'quantity'      => $qty,
            'unit'          => $data['unit'] ?: 'Unit',
            'unit_price_fx' => $price,
            'total_fx'      => $totalFx,
            'weight_kg'     => $data['weight_kg'] ?? null,
            'notes'         => $data['notes'] ?? null,
        ]);

        $shipment->recalculateLandedCost(true);

        return back()->with('success', __('تم إضافة الصنف وتحديث إجمالي البضاعة وتكلفة الوحدة'));
    }

    public function destroyItem(ImportShipment $shipment, ImportShipmentItem $item)
    {
        abort_unless((int) $item->shipment_id === (int) $shipment->id, 404);
        $item->delete();
        $shipment->recalculateLandedCost(true);

        return back()->with('success', __('تم حذف الصنف وإعادة احتساب التكلفة'));
    }

    public function storeCost(Request $request, ImportShipment $shipment)
    {
        abort_unless($request->user()->hasPermission('imports.costs'), 403);

        $data = $request->validate([
            'cost_type'             => 'required|in:' . implode(',', array_keys(ImportShipmentCost::COST_TYPES)),
            'description'           => 'required|string|max:220',
            'cost_date'             => 'required|date',
            'currency'              => 'nullable|string|max:12',
            'amount_fx'             => 'required|numeric|min:0.01|max:999999999.99',
            'exchange_rate'         => 'nullable|numeric|min:0.0001|max:999999',
            'sync_to_shipment_cost' => 'nullable|boolean',
            'post_to_treasury'      => 'nullable|boolean',
            'treasury_sheet_id'     => 'nullable|exists:treasury_sheets,id',
        ]);

        $config = Setting::importsConfig();
        $currency = strtoupper((string) ($data['currency'] ?: $config['local_currency']));
        $rate = max(0.0001, (float) ($data['exchange_rate'] ?? ($currency === $config['local_currency'] ? 1 : $shipment->exchange_rate)));
        $amountFx = (float) $data['amount_fx'];
        $amountLocal = round($amountFx * $rate, 2);

        $postToTreasury = $request->boolean('post_to_treasury')
            && $request->user()->canAccessTreasury()
            && !empty($data['treasury_sheet_id']);

        DB::transaction(function () use ($request, $shipment, $data, $currency, $rate, $amountFx, $amountLocal, $postToTreasury) {
            $cost = ImportShipmentCost::create([
                'shipment_id'       => $shipment->id,
                'cost_type'         => $data['cost_type'],
                'description'       => $data['description'],
                'cost_date'         => $data['cost_date'],
                'currency'          => $currency,
                'amount_fx'         => $amountFx,
                'exchange_rate'     => $rate,
                'amount_local'      => $amountLocal,
                'treasury_sheet_id' => $postToTreasury ? $data['treasury_sheet_id'] : null,
                'created_by'        => $request->user()->id,
            ]);

            if ($request->boolean('sync_to_shipment_cost')) {
                $fieldMap = [
                    'freight'   => 'freight_amount_local',
                    'insurance' => 'insurance_amount_local',
                    'customs'   => 'customs_duty_amount',
                    'clearance' => 'clearance_fees_amount',
                    'transport' => 'inland_transport_amount',
                    'other'     => 'other_costs_amount',
                ];
                if (isset($fieldMap[$cost->cost_type])) {
                    $col = $fieldMap[$cost->cost_type];
                    $shipment->{$col} = round((float) $shipment->{$col} + $amountLocal, 2);
                    $shipment->recalculateLandedCost(false);
                }
            }

            if ($postToTreasury) {
                $this->createTreasuryLineForCost($request->user(), $shipment, $cost, (int) $data['treasury_sheet_id']);
            }
        });

        ActivityLog::record('import_cost_saved', null, ['name' => $shipment->shipment_code . ' - ' . $data['description']]);

        if ($data['cost_type'] === 'goods_payment') {
            $shipment->unsetRelation('costs');
            $summary = $shipment->paymentSummary();
            $msg = __('تم تسجيل دفعة للمورد — المدفوع: :paid :cur · المتبقي: :rem :cur', [
                'paid' => number_format($summary['paid_supplier_fx'], 2, '.', ''),
                'rem'  => number_format($summary['remaining_supplier_fx'], 2, '.', ''),
                'cur'  => $summary['currency'],
            ]);
            if ($postToTreasury) {
                $msg .= ' (' . __('تم الترحيل للخزنة') . ')';
            }

            return back()->with('success', $msg);
        }

        return back()->with('success', $postToTreasury
            ? __('تم تسجيل المصروف وترحيله إلى يومية الخزنة بنجاح')
            : __('تم تسجيل المصروف على الشحنة بنجاح'));
    }

    public function postCostToTreasury(Request $request, ImportShipment $shipment, ImportShipmentCost $cost)
    {
        abort_unless((int) $cost->shipment_id === (int) $shipment->id, 404);
        abort_unless($request->user()->hasPermission('imports.costs') && $request->user()->canAccessTreasury(), 403);
        abort_if($cost->treasury_line_id !== null, 422, __('تم ترحيل هذا المصروف للخزنة مسبقاً.'));

        $data = $request->validate([
            'treasury_sheet_id' => 'required|exists:treasury_sheets,id',
        ]);

        DB::transaction(function () use ($request, $shipment, $cost, $data) {
            $this->createTreasuryLineForCost($request->user(), $shipment, $cost, (int) $data['treasury_sheet_id']);
        });

        ActivityLog::record('import_cost_treasury', null, ['name' => $shipment->shipment_code . ' - ' . $cost->description]);

        return back()->with('success', __('تم ترحيل المصروف إلى يومية الخزنة بنجاح'));
    }

    public function destroyCost(Request $request, ImportShipment $shipment, ImportShipmentCost $cost)
    {
        abort_unless((int) $cost->shipment_id === (int) $shipment->id, 404);
        abort_unless($request->user()->hasPermission('imports.costs'), 403);
        abort_if($cost->treasury_line_id !== null, 422, __('لا يمكن حذف مصروف مُرحّل للخزنة قبل حذف قيده من الخزنة.'));

        $isGoodsPayment = $cost->cost_type === 'goods_payment';
        $cost->delete();

        return back()->with('success', $isGoodsPayment
            ? __('تم حذف الدفعة وإعادة احتساب المتبقي للمورد')
            : __('تم حذف سطر المصروف'));
    }

    public function uploadAttachment(Request $request, ImportShipment $shipment)
    {
        $request->validate([
            'kind'  => 'required|in:' . implode(',', array_keys(ImportShipmentAttachment::KINDS)),
            'file'  => 'required|file|max:' . (Setting::maxUploadMb() * 1024),
            'notes' => 'nullable|string|max:255',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $allowed = Setting::allowedExtensions();
        if (in_array($ext, Setting::FORBIDDEN_EXTENSIONS, true) || (!empty($allowed) && !in_array($ext, $allowed, true))) {
            return back()->withErrors(['file' => __('امتداد الملف غير مسموح به أمنياً.')]);
        }

        $storedPath = Storage::disk('local')->putFile("imports/shipments/{$shipment->id}", $file);

        $att = ImportShipmentAttachment::create([
            'shipment_id'   => $shipment->id,
            'kind'          => $request->input('kind'),
            'original_name' => $file->getClientOriginalName(),
            'path'          => $storedPath,
            'mime_type'     => $file->getClientMimeType(),
            'extension'     => $ext,
            'size'          => (int) $file->getSize(),
            'notes'         => $request->input('notes'),
            'uploaded_by'   => $request->user()->id,
        ]);

        ActivityLog::record('import_doc_uploaded', null, ['name' => $shipment->shipment_code . ' - ' . $att->original_name]);

        return back()->with('success', __('تم رفع مستند الشحنة بنجاح'));
    }

    public function downloadAttachment(ImportShipment $shipment, ImportShipmentAttachment $attachment)
    {
        abort_unless((int) $attachment->shipment_id === (int) $shipment->id, 404);

        $clean = ltrim(str_replace('\\', '/', $attachment->path), '/');
        abort_if(str_contains($clean, '..') || !Storage::disk('local')->exists($clean), 404);

        $safeName = str_replace(["\r", "\n", '"', '/'], '_', $attachment->original_name);

        return response()->download(Storage::disk('local')->path($clean), $safeName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroyAttachment(ImportShipment $shipment, ImportShipmentAttachment $attachment)
    {
        abort_unless((int) $attachment->shipment_id === (int) $shipment->id, 404);

        $clean = ltrim(str_replace('\\', '/', $attachment->path), '/');
        if (!str_contains($clean, '..') && Storage::disk('local')->exists($clean)) {
            Storage::disk('local')->delete($clean);
        }

        ActivityLog::record('import_doc_deleted', null, ['name' => $shipment->shipment_code . ' - ' . $attachment->original_name]);
        $attachment->delete();

        return back()->with('success', __('تم حذف مستند الشحنة'));
    }

    public function exportCsv()
    {
        $filename = 'nubar-imports-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Shipment Code', 'Title', 'Supplier', 'Stage', 'Mode', 'Incoterm',
                'Origin Country', 'Origin Port', 'Destination Port', 'B/L Number',
                'Container No', 'ACID', 'Customs Declaration', 'Currency', 'Exchange Rate',
                'Goods FX', 'Paid Supplier FX', 'Remaining Supplier FX', 'Payment %', 'Payment Status',
                'Freight Local', 'Customs Duty', 'Clearance Fees',
                'Inland Transport', 'Landed Cost Local', 'ETD', 'ETA', 'Actual Arrival', 'Assignee',
            ]);

            ImportShipment::with(['supplier', 'assignee', 'costs', 'bankDocuments'])
                ->orderByDesc('id')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $s) {
                        $pay = $s->paymentSummary();
                        fputcsv($out, [
                            $s->shipment_code,
                            $s->title,
                            $s->supplier?->display_name ?? '-',
                            __(ImportShipment::STAGES[$s->stage] ?? $s->stage),
                            __(ImportShipment::MODES[$s->shipping_mode] ?? $s->shipping_mode),
                            $s->incoterm,
                            $s->origin_country,
                            $s->origin_port,
                            $s->destination_port,
                            $s->bl_number,
                            $s->container_number,
                            $s->acid_number,
                            $s->customs_declaration_no,
                            $s->currency,
                            $s->exchange_rate,
                            $s->goods_amount_fx,
                            $pay['paid_supplier_fx'],
                            $pay['remaining_supplier_fx'],
                            $pay['supplier_pct'] . '%',
                            __(ImportShipment::PAYMENT_STATUSES[$pay['supplier_status']] ?? $pay['supplier_status']),
                            $s->freight_amount_local,
                            $s->customs_duty_amount,
                            $s->clearance_fees_amount,
                            $s->inland_transport_amount,
                            $s->landed_cost_local,
                            $s->etd_date?->format('Y-m-d'),
                            $s->expected_arrival_date?->format('Y-m-d'),
                            $s->actual_arrival_date?->format('Y-m-d'),
                            $s->assignee?->name ?? '-',
                        ]);
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function createTreasuryLineForCost(User $actor, ImportShipment $shipment, ImportShipmentCost $cost, int $sheetId): void
    {
        $line = TreasuryLine::create([
            'sheet_id'             => $sheetId,
            'entry_date'           => $cost->cost_date?->toDateString() ?? now()->toDateString(),
            'sector'               => __('الاستيراد والشحن'),
            'management'           => __('إدارة الاستيراد'),
            'department'           => __('التخليص والجمارك'),
            'responsible_name'     => $shipment->assignee?->name ?? $actor->name,
            'executor_name'        => $actor->name,
            'receiver_name'        => $shipment->supplier?->display_name ?? ($shipment->customs_broker ?: __('مورد / مخلص جمركي')),
            'document_number'      => $shipment->shipment_code,
            'incoming_amount'      => 0,
            'outgoing_amount'      => round((float) $cost->amount_local, 2),
            'nubar_party_label'    => __('إدارة الاستيراد والشحن'),
            'client_party_label'   => $shipment->supplier?->display_name ?? $shipment->title,
            'account_name_label'   => __(ImportShipmentCost::COST_TYPES[$cost->cost_type] ?? $cost->cost_type) . ': ' . $shipment->shipment_code,
            'payment_method_label' => __('مصروف استيراد'),
            'notes'                => $cost->description . ' (' . $shipment->title . ')',
            'created_by'           => $actor->id,
        ]);

        $cost->update([
            'treasury_sheet_id' => $sheetId,
            'treasury_line_id'  => $line->id,
        ]);
    }

    private function validateShipment(Request $request): array
    {
        return $request->validate([
            'title'                   => 'required|string|max:220',
            'brand_name'              => 'nullable|string|max:120',
            'cargo_category'          => 'nullable|in:' . implode(',', array_keys(ImportShipment::CARGO_CATEGORIES)),
            'supplier_id'             => 'nullable|exists:import_suppliers,id',
            'folder_id'               => 'nullable|exists:folders,id',
            'stage'                   => 'nullable|in:' . implode(',', array_keys(ImportShipment::STAGES)),
            'shipping_mode'           => 'nullable|in:' . implode(',', array_keys(ImportShipment::MODES)),
            'incoterm'                => 'nullable|string|max:20',
            'origin_country'          => 'nullable|string|max:100',
            'origin_port'             => 'nullable|string|max:120',
            'destination_port'        => 'nullable|string|max:120',
            'shipping_line'           => 'nullable|string|max:140',
            'bl_number'               => 'nullable|string|max:100',
            'container_number'        => 'nullable|string|max:100',
            'container_type'          => 'nullable|string|max:60',
            'customs_declaration_no'  => 'nullable|string|max:100',
            'acid_number'             => 'nullable|string|max:60',
            'customs_broker'          => 'nullable|string|max:140',
            'currency'                => 'nullable|string|max:12',
            'exchange_rate'           => 'nullable|numeric|min:0.0001|max:999999',
            'goods_amount_fx'         => 'nullable|numeric|min:0|max:999999999.99',
            'freight_amount_local'    => 'nullable|numeric|min:0|max:999999999.99',
            'insurance_amount_local'  => 'nullable|numeric|min:0|max:999999999.99',
            'customs_duty_amount'     => 'nullable|numeric|min:0|max:999999999.99',
            'clearance_fees_amount'   => 'nullable|numeric|min:0|max:999999999.99',
            'inland_transport_amount' => 'nullable|numeric|min:0|max:999999999.99',
            'other_costs_amount'      => 'nullable|numeric|min:0|max:999999999.99',
            'order_date'              => 'nullable|date',
            'etd_date'                => 'nullable|date',
            'expected_arrival_date'   => 'nullable|date',
            'actual_arrival_date'     => 'nullable|date',
            'customs_release_date'    => 'nullable|date',
            'received_date'           => 'nullable|date',
            'assigned_to'             => 'nullable|exists:users,id',
            'notes'                   => 'nullable|string|max:5000',
        ]);
    }
}
