<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CrmProduct;
use App\Models\CrmStage;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CrmSettingsController extends Controller
{
    public function index()
    {
        $crm = Setting::crmConfig();
        $stages = CrmStage::orderBy('sort_order')->get();
        $products = CrmProduct::orderBy('name')->get();

        return view('crm.settings', compact('crm', 'stages', 'products'));
    }

    public function updateConfig(Request $request)
    {
        abort_unless($request->user()->hasPermission('crm.settings'), 403, __('صلاحية السوبر أدمن مطلوبة لتعديل إعدادات الـ CRM.'));

        $data = $request->validate([
            'crm_default_currency' => 'required|string|max:12',
            'crm_default_tax_pct'  => 'required|numeric|min:0|max:100',
            'crm_monthly_target'   => 'required|numeric|min:0|max:999999999.99',
            'crm_quote_terms'      => 'nullable|string|max:2000',
        ]);

        $data['crm_default_currency'] = strtoupper(trim($data['crm_default_currency']));
        foreach ($data as $k => $v) {
            Setting::write($k, $v);
        }

        ActivityLog::record('crm_settings_updated', null, []);

        return back()->with('success', __('تم حفظ إعدادات الـ CRM بنجاح'));
    }

    public function storeStage(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('صلاحية السوبر أدمن مطلوبة لتعديل إعدادات الـ CRM.'));

        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'name_en'      => 'nullable|string|max:100',
            'probability'  => 'required|integer|min:0|max:100',
            'color'        => 'required|in:' . implode(',', array_keys(CrmStage::COLORS)),
            'sort_order'   => 'required|integer|min:1|max:100',
            'rotting_days' => 'required|integer|min:0|max:365',
            'is_won'       => 'nullable|boolean',
            'is_lost'      => 'nullable|boolean',
        ]);

        CrmStage::create([
            'name'         => $data['name'],
            'name_en'      => $data['name_en'] ?? null,
            'slug'         => Str::slug($data['name_en'] ?: $data['name'], '_') . '_' . Str::lower(Str::random(4)),
            'probability'  => $data['probability'],
            'color'        => $data['color'],
            'sort_order'   => $data['sort_order'],
            'rotting_days' => $data['rotting_days'],
            'is_won'       => $request->boolean('is_won'),
            'is_lost'      => $request->boolean('is_lost'),
        ]);

        return back()->with('success', __('تم إضافة مرحلة المبيعات بنجاح'));
    }

    public function destroyStage(Request $request, CrmStage $stage)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('صلاحية السوبر أدمن مطلوبة لتعديل إعدادات الـ CRM.'));
        abort_if($stage->deals()->exists(), 422, __('لا يمكن حذف مرحلة مرتبطة بصفقات حالية.'));
        $stage->delete();

        return back()->with('success', __('تم حذف المرحلة'));
    }

    public function storeProduct(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('صلاحية السوبر أدمن مطلوبة لتعديل إعدادات الـ CRM.'));

        $data = $request->validate([
            'sku'         => 'nullable|string|max:60',
            'name'        => 'required|string|max:180',
            'name_en'     => 'nullable|string|max:180',
            'category'    => 'nullable|string|max:80',
            'unit'        => 'required|string|max:40',
            'unit_price'  => 'required|numeric|min:0|max:999999999.99',
            'tax_rate'    => 'required|numeric|min:0|max:100',
            'description' => 'nullable|string|max:500',
        ]);

        $sku = filled($data['sku'] ?? null)
            ? strtoupper(trim($data['sku']))
            : 'PRD-' . strtoupper(Str::random(5));

        CrmProduct::create([
            'sku'         => $sku,
            'name'        => $data['name'],
            'name_en'     => $data['name_en'] ?? null,
            'category'    => $data['category'] ?? null,
            'unit'        => $data['unit'],
            'unit_price'  => $data['unit_price'],
            'tax_rate'    => $data['tax_rate'],
            'is_active'   => true,
            'description' => $data['description'] ?? null,
            'created_by'  => $request->user()->id,
        ]);

        return back()->with('success', __('تم إضافة الصنف / الخدمة بنجاح'));
    }

    public function destroyProduct(Request $request, CrmProduct $product)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('صلاحية السوبر أدمن مطلوبة لتعديل إعدادات الـ CRM.'));
        $product->delete();
        return back()->with('success', __('تم حذف الصنف'));
    }
}
