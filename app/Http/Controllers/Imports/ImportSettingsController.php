<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ImportShipment;
use App\Models\Setting;
use Illuminate\Http\Request;

class ImportSettingsController extends Controller
{
    public function index()
    {
        $config = Setting::importsConfig();
        $currencies = ImportShipment::CURRENCIES;
        $incoterms = ImportShipment::INCOTERMS;

        return view('imports.settings', compact('config', 'currencies', 'incoterms'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'imports_default_currency'      => 'required|string|max:12',
            'imports_local_currency'        => 'required|string|max:12',
            'imports_default_exchange_rate' => 'required|numeric|min:0.0001|max:999999',
            'imports_default_port'          => 'nullable|string|max:120',
            'imports_default_incoterm'      => 'required|string|max:20',
        ]);

        Setting::write('imports_default_currency', strtoupper(trim($data['imports_default_currency'])));
        Setting::write('imports_local_currency', strtoupper(trim($data['imports_local_currency'])));
        Setting::write('imports_default_exchange_rate', (string) $data['imports_default_exchange_rate']);
        Setting::write('imports_default_port', trim((string) ($data['imports_default_port'] ?? '')));
        Setting::write('imports_default_incoterm', strtoupper(trim($data['imports_default_incoterm'])));

        ActivityLog::record('import_settings_updated');

        return back()->with('success', __('تم حفظ إعدادات الاستيراد والشحن بنجاح'));
    }
}
