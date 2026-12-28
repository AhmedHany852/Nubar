<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ImportSupplier;
use Illuminate\Http\Request;

class ImportSupplierController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $country = trim((string) $request->query('country', ''));

        $suppliers = ImportSupplier::withCount('shipments')
            ->withSum(['shipments as total_landed_local' => fn ($s) => $s->where('stage', '!=', 'cancelled')], 'landed_cost_local')
            ->when($q !== '', function ($qry) use ($q) {
                $term = '%' . addcslashes($q, '%_\\') . '%';
                $qry->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('name_en', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('contact_person', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($country !== '', fn ($qry) => $qry->where('country', $country))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $countries = ImportSupplier::whereNotNull('country')
            ->where('country', '!=', '')
            ->distinct()
            ->orderBy('country')
            ->pluck('country');

        return view('imports.suppliers', compact('suppliers', 'countries'));
    }

    public function store(Request $request)
    {
        $data = $this->validateSupplier($request);

        $supplier = ImportSupplier::create([
            'code'           => ImportSupplier::nextCode(),
            'name'           => $data['name'],
            'name_en'        => $data['name_en'] ?? null,
            'country'        => $data['country'] ?? null,
            'currency'       => strtoupper((string) ($data['currency'] ?? 'USD')),
            'contact_person' => $data['contact_person'] ?? null,
            'phone'          => $data['phone'] ?? null,
            'email'          => $data['email'] ?? null,
            'website'        => $data['website'] ?? null,
            'address'        => $data['address'] ?? null,
            'bank_details'   => $data['bank_details'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'is_active'      => $request->boolean('is_active', true),
            'created_by'     => $request->user()->id,
        ]);

        ActivityLog::record('import_supplier_saved', null, ['name' => $supplier->name]);

        return back()->with('success', __('تم إضافة المورد الخارجي بنجاح'));
    }

    public function update(Request $request, ImportSupplier $supplier)
    {
        $data = $this->validateSupplier($request);

        $supplier->update([
            'name'           => $data['name'],
            'name_en'        => $data['name_en'] ?? null,
            'country'        => $data['country'] ?? null,
            'currency'       => strtoupper((string) ($data['currency'] ?? $supplier->currency)),
            'contact_person' => $data['contact_person'] ?? null,
            'phone'          => $data['phone'] ?? null,
            'email'          => $data['email'] ?? null,
            'website'        => $data['website'] ?? null,
            'address'        => $data['address'] ?? null,
            'bank_details'   => $data['bank_details'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'is_active'      => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('import_supplier_saved', null, ['name' => $supplier->name]);

        return back()->with('success', __('تم تحديث بيانات المورد بنجاح'));
    }

    public function destroy(ImportSupplier $supplier)
    {
        $supplier->delete();

        return back()->with('success', __('تم حذف المورد'));
    }

    public function quickStore(Request $request)
    {
        $data = $request->validate([
            'name'    => 'required|string|max:180',
            'country' => 'nullable|string|max:100',
        ]);

        $name = trim($data['name']);
        $existing = ImportSupplier::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')])->first();

        if (!$existing) {
            $existing = ImportSupplier::create([
                'code'       => ImportSupplier::nextCode(),
                'name'       => $name,
                'country'    => $data['country'] ?? null,
                'currency'   => 'USD',
                'is_active'  => true,
                'created_by' => $request->user()->id,
            ]);
            ActivityLog::record('import_supplier_saved', null, ['name' => $existing->name]);
        }

        return response()->json([
            'id'    => $existing->id,
            'label' => $existing->display_name . ($existing->country ? ' (' . $existing->country . ')' : ''),
        ]);
    }

    private function validateSupplier(Request $request): array
    {
        return $request->validate([
            'name'           => 'required|string|max:180',
            'name_en'        => 'nullable|string|max:180',
            'country'        => 'nullable|string|max:100',
            'currency'       => 'nullable|string|max:12',
            'contact_person' => 'nullable|string|max:160',
            'phone'          => 'nullable|string|max:50',
            'email'          => 'nullable|email|max:160',
            'website'        => 'nullable|string|max:180',
            'address'        => 'nullable|string|max:255',
            'bank_details'   => 'nullable|string|max:2000',
            'notes'          => 'nullable|string|max:2000',
            'is_active'      => 'nullable|boolean',
        ]);
    }
}
