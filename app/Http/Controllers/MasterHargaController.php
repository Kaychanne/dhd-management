<?php
namespace App\Http\Controllers;

use App\Models\MasterHarga;
use App\Models\Material;
use App\Models\Supplier;
use Illuminate\Http\Request;

class MasterHargaController extends Controller
{
    public function index()
    {
        $prices = MasterHarga::with([
            'material.category',
            'material.brand',
            'supplier'
        ])->latest('price_date')->latest('id')->get();

        $totalMaterials = Material::count();
        $totalPrices = MasterHarga::count();

        return view('masterharga', compact(
            'prices',
            'totalMaterials',
            'totalPrices'
        ));
    }

    public function create()
    {
        $materials = Material::with(['category', 'brand'])->orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('masterharga.create', compact('materials', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'supplier_id' => 'required|exists:supplier,id',
            'price' => 'required|numeric|min:0',
            'price_date' => 'required|date',
            'is_reference' => 'required|boolean',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            if ((bool) $validated['is_reference']) {
                MasterHarga::where('material_id', $validated['material_id'])
                    ->update(['is_reference' => false]);
            }

            MasterHarga::create($validated);
        });

        return redirect()
            ->route('masterharga.index')
            ->with('success', 'Data harga berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $price = MasterHarga::with(['material.category', 'material.brand', 'supplier'])
            ->findOrFail($id);

        $materials = Material::with(['category', 'brand'])->orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('masterharga.edit', compact('price', 'materials', 'suppliers'));
    }

    public function update(Request $request, $id)
    {
        $price = MasterHarga::findOrFail($id);

        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'supplier_id' => 'required|exists:supplier,id',
            'price' => 'required|numeric|min:0',
            'price_date' => 'required|date',
            'is_reference' => 'required|boolean',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($price, $validated) {
            if ((bool) $validated['is_reference']) {
                MasterHarga::where('material_id', $validated['material_id'])
                    ->where('id', '!=', $price->id)
                    ->update(['is_reference' => false]);
            }

            $price->update($validated);
        });

        return redirect()
            ->route('masterharga.index')
            ->with('success', 'Data harga berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $price = MasterHarga::findOrFail($id);
        $price->delete();

        return redirect()
            ->route('masterharga.index')
            ->with('success', 'Data harga berhasil dihapus!');
    }
}