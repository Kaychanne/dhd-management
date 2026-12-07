<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\MasterHarga;
use App\Models\Material;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    // ==============================
    // HELPER: AMBIL HARGA ACUAN PER MATERIAL
    // ==============================
    private function getHargaAcuanMap()
    {
        $prices = MasterHarga::orderByDesc('is_reference')
            ->orderByDesc('price_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy('material_id');

        return $prices->map(function ($items) {
            $ref = $items->where('is_reference', true)->sortByDesc('price')->first() ?? $items->first();
            return $ref ? (float) $ref->price : 0.0;
        });
    }

    // ==============================
    // HELPER: SIMPAN / UPDATE HARGA ACUAN KE MASTER HARGA
    // ==============================
    private function syncHargaAcuan(int $materialId, $referencePrice, bool $isUpdate = false): void
    {
        if ($referencePrice === null || $referencePrice === '') {
            return;
        }

        MasterHarga::where('material_id', $materialId)->update(['is_reference' => false]);

        $existingRef = $isUpdate
            ? MasterHarga::where('material_id', $materialId)->orderByDesc('id')->first()
            : null;

        if ($existingRef) {
            $existingRef->update([
                'price' => $referencePrice,
                'price_date' => now()->toDateString(),
                'is_reference' => true,
            ]);
        } else {
            MasterHarga::create([
                'material_id' => $materialId,
                'supplier_id' => null,
                'price' => $referencePrice,
                'price_date' => now()->toDateString(),
                'is_reference' => true,
                'notes' => $isUpdate ? 'Harga acuan dari form edit material' : 'Harga acuan dari form tambah material',
            ]);
        }
    }

    // ==============================
    // HALAMAN INVENTORI
    // ==============================
    public function index()
    {
        $categories = Category::all();

        $materials = Material::with(['category', 'brand'])->get();
        $hargaAcuanMap = $this->getHargaAcuanMap();

        $materials->each(function ($item) use ($hargaAcuanMap) {
            $item->harga_acuan = $hargaAcuanMap->get($item->id, 0.0);
        });

        // Menghitung material dengan stok aman
        $stokAmanCount = $materials->filter(function ($item) {
            return (float) $item->stok > (float) $item->minimum_stock;
        })->count();

        // Menghitung material dengan stok menipis
        $stokMenipisCount = $materials->filter(function ($item) {
            return (float) $item->stok > 0 &&
                   (float) $item->stok <= (float) $item->minimum_stock;
        })->count();

        // Menghitung material dengan stok habis
        $stokHabisCount = $materials->filter(function ($item) {
            return (float) $item->stok <= 0;
        })->count();

        // Menghitung total stok seluruh material
        $totalStok = $materials->sum('stok');

        // Menghitung nilai persediaan berdasarkan harga acuan dari MasterHarga
        $nilaiPersediaan = $materials->sum(function ($item) {
            return (float) $item->stok * (float) $item->harga_acuan;
        });

        return view('inventori', compact(
            'categories',
            'materials',
            'stokAmanCount',
            'stokMenipisCount',
            'stokHabisCount',
            'totalStok',
            'nilaiPersediaan'
        ));
    }

    // ==============================
    // HALAMAN TAMBAH MATERIAL
    // ==============================
    public function create()
    {
        $categories = Category::all();
        $brands = Brand::all();

        return view('materials.create', compact('categories', 'brands'));
    }

    // ==============================
    // DETAIL MATERIAL
    // ==============================
    public function show($id)
    {
        $material = Material::findOrFail($id);

        $hargaAcuan = MasterHarga::where('material_id', $material->id)
            ->orderByDesc('is_reference')
            ->orderByDesc('price_date')
            ->orderByDesc('id')
            ->value('price') ?? 0;

        $material->harga_acuan = (float) $hargaAcuan;

        return view('materials.show', compact('material'));
    }

    // ==============================
    // HALAMAN EDIT MATERIAL
    // ==============================
    public function edit($id)
    {
        $material = Material::findOrFail($id);
        $categories = Category::all();
        $brands = Brand::all();

        $hargaAcuan = MasterHarga::where('material_id', $material->id)
            ->orderByDesc('is_reference')
            ->orderByDesc('price_date')
            ->orderByDesc('id')
            ->value('price') ?? 0;

        $material->harga_acuan = (float) $hargaAcuan;

        return view('materials.edit', compact(
            'material',
            'categories',
            'brands'
        ));
    }

    // ==============================
    // UPDATE MATERIAL
    // ==============================
    public function update(Request $request, $id)
    {
        $material = Material::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|unique:materials,code,' . $id,
            'name' => 'required',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'series' => 'required',
            'specification' => 'required',
            'size' => 'required',
            'color' => 'required',
            'motif' => 'required',
            'finish' => 'required',
            'unit' => 'required',
            'reference_price' => 'nullable|numeric|min:0',
            'stok' => 'required|integer|min:0',
            'minimum_stock' => 'required|numeric|min:0',
            'description' => 'required',
        ]);

        $materialData = collect($validated)->except('reference_price')->toArray();
        $material->update($materialData);

        $this->syncHargaAcuan($material->id, $request->input('reference_price'), true);

        return redirect()
            ->route('inventori.index')
            ->with('success', 'Data material berhasil diperbarui!');
    }

    // ==============================
    // HAPUS MATERIAL
    // ==============================
    public function destroy($id)
    {
        $material = Material::findOrFail($id);

        $material->delete();

        return redirect()
            ->route('inventori.index')
            ->with('success', 'Material berhasil dihapus!');
    }

    // ==============================
    // SIMPAN MATERIAL BARU
    // ==============================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|unique:materials,code',
            'name' => 'required',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'series' => 'required',
            'specification' => 'required',
            'size' => 'required',
            'color' => 'required',
            'motif' => 'required',
            'finish' => 'required',
            'unit' => 'required',
            'reference_price' => 'nullable|numeric|min:0',
            'stok' => 'required|numeric|min:0',
            'minimum_stock' => 'required|numeric|min:0',
            'description' => 'required',
        ]);

        $materialData = collect($validated)->except('reference_price')->toArray();
        $material = Material::create($materialData);

        $this->syncHargaAcuan($material->id, $request->input('reference_price'), false);

        return redirect()
            ->route('inventori.index')
            ->with('success', 'Material berhasil ditambahkan!');
    }
}