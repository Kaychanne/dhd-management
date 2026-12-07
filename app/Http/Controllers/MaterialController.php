<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\MasterHarga;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaterialController extends Controller
{

    private function warehouseCategories()
    {
        return Category::whereIn('name', [
            'Stok Cat',
            'Stok Electrical',
            'Bahan Kantor Workshop',
            'Stok Plumbing',
        ])->orderBy('id')->get();
    }

    private function getHargaAcuanMap()
    {
        $prices = MasterHarga::orderByDesc('is_reference')
            ->orderByDesc('price_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy('material_id');

        return $prices->map(function ($items) {
            $ref = $items->where('is_reference', true)->first() ?? $items->first();
            return $ref ? (float) $ref->price : 0.0;
        });
    }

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

    public function index(Request $request)
{
    $categories = Category::orderBy('name')->get();

    // Hitung stok aktual tiap material dari inventory_transactions
    $stockSub = DB::table('inventory_transactions')
        ->select('material_id')
        ->selectRaw("
            COALESCE(SUM(
                CASE
                    WHEN LOWER(type) = 'in' THEN quantity
                    WHEN LOWER(type) = 'out' THEN -quantity
                    ELSE 0
                END
            ), 0) AS actual_stock
        ")
        ->groupBy('material_id');

    $materials = DB::table('materials as m')
        ->leftJoinSub($stockSub, 's', fn ($join) => $join->on('m.id', '=', 's.material_id'))
        ->leftJoin('categories as c', 'm.category_id', '=', 'c.id')
        ->leftJoin('brands as b', 'm.brand_id', '=', 'b.id')
        ->select(
            'm.id',
            'm.code',
            'm.name',
            'm.unit',
            'm.minimum_stock',
            'c.name as category_name',
            'b.name as brand_name',
            DB::raw('COALESCE(s.actual_stock, 0) as actual_stock')
        )
        ->orderBy('m.name')
        ->get();

    $hargaAcuanMap = $this->getHargaAcuanMap();

    $materials->each(function ($item) use ($hargaAcuanMap) {
        $item->harga_acuan = $hargaAcuanMap->get($item->id, 0.0);
        $item->stock_value = (float) $item->actual_stock * (float) $item->harga_acuan;
    });

    // Statistik Dashboard (real-time dari transaksi)
    $totalMaterials = $materials->count();
    $totalStok = $materials->sum('actual_stock');
    $nilaiPersediaan = $materials->sum('stock_value');

    $stokMenipisCount = $materials->filter(function ($item) {
        return (float) $item->actual_stock > 0 &&
               (float) $item->actual_stock <= (float) $item->minimum_stock;
    })->count();

    $stokHabisCount = $materials->filter(function ($item) {
        return (float) $item->actual_stock <= 0;
    })->count();

    $barangMasukCount = DB::table('inventory_transactions')
        ->whereRaw("LOWER(type) = 'in'")
        ->whereMonth('transaction_date', now()->month)
        ->whereYear('transaction_date', now()->year)
        ->sum('quantity');

    $barangKeluarCount = DB::table('inventory_transactions')
        ->whereRaw("LOWER(type) = 'out'")
        ->whereMonth('transaction_date', now()->month)
        ->whereYear('transaction_date', now()->year)
        ->sum('quantity');

    // Daftar barang yang stoknya menipis / habis untuk perhatian cepat
    $criticalMaterials = $materials
        ->filter(fn ($item) => (float) $item->actual_stock <= (float) $item->minimum_stock)
        ->sortBy('actual_stock')
        ->values();

    // Riwayat Barang Keluar (untuk proyek apa / keterangan pemakaian)
    $outgoingQuery = DB::table('inventory_transactions as it')
        ->join('materials as m', 'it.material_id', '=', 'm.id')
        ->leftJoin('categories as c', 'm.warehouse_category_id', '=', 'c.id')
        ->whereRaw("LOWER(it.type) = 'out'")
        ->select(
            'it.id',
            'it.transaction_date',
            'it.reference_number',
            'it.quantity',
            'it.notes',
            'm.code as material_code',
            'm.name as material_name',
            'm.unit as material_unit',
            'c.name as warehouse_name'
        );

    if ($request->filled('periode')) {
        [$year, $month] = explode('-', $request->periode);
        $outgoingQuery->whereYear('it.transaction_date', (int) $year)
                      ->whereMonth('it.transaction_date', (int) $month);
    }

    $outgoingTransactions = $outgoingQuery
        ->orderByDesc('it.transaction_date')
        ->orderByDesc('it.id')
        ->get();

    return view('inventori', compact(
        'categories',
        'totalMaterials',
        'totalStok',
        'nilaiPersediaan',
        'stokMenipisCount',
        'stokHabisCount',
        'barangMasukCount',
        'barangKeluarCount',
        'criticalMaterials',
        'outgoingTransactions'
    ));
}

    public function create()
    {
        $categories = Category::all();
        $warehouseCategories = $this->warehouseCategories();
        $brands = Brand::all();

        return view('materials.create', compact('categories', 'warehouseCategories', 'brands'));
    }

    public function show($id)
    {
        $material = Material::findOrFail($id);
        $material->harga_acuan = (float) (MasterHarga::where('material_id', $material->id)
            ->orderByDesc('is_reference')
            ->orderByDesc('price_date')
            ->orderByDesc('id')
            ->value('price') ?? 0);

        return view('materials.show', compact('material'));
    }

    public function edit($id)
    {
        $material = Material::findOrFail($id);
        $categories = Category::all();
        $warehouseCategories = $this->warehouseCategories();
        $brands = Brand::all();

        $material->harga_acuan = (float) (MasterHarga::where('material_id', $material->id)
            ->orderByDesc('is_reference')
            ->orderByDesc('price_date')
            ->orderByDesc('id')
            ->value('price') ?? 0);

        return view('materials.edit', compact('material', 'categories', 'warehouseCategories', 'brands'));
    }

    public function store(Request $request)
    {
        $defaultWarehouseId = $this->warehouseCategories()->value('id');

        $validated = $request->validate([
            'code' => 'required|unique:materials,code',
            'name' => 'required',
            'category_id' => 'required|exists:categories,id',
            'warehouse_category_id' => 'nullable|exists:categories,id',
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

        DB::transaction(function () use ($validated, $request, $defaultWarehouseId) {
            $materialData = collect($validated)->except('reference_price')->toArray();
            $materialData['warehouse_category_id'] = $validated['warehouse_category_id'] ?? $defaultWarehouseId;

            $material = Material::create($materialData);
            $unitPrice = (float) ($request->input('reference_price') ?? 0);
            $this->syncHargaAcuan($material->id, $request->input('reference_price'), false);

            if ((float) $material->stok > 0) {
                DB::table('inventory_transactions')->insert([
                    'material_id' => $material->id,
                    'supplier_id' => null,
                    'type' => 'in',
                    'quantity' => $material->stok,
                    'unit_price' => $unitPrice,
                    'total_price' => (float) $material->stok * $unitPrice,
                    'transaction_date' => now()->toDateString(),
                    'reference_number' => (string) Str::uuid(),
                    'notes' => 'Stok awal dari form material',
                ]);
            }
        });

        return redirect()
            ->route('inventori.index')
            ->with('success', 'Material berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $material = Material::findOrFail($id);
        $defaultWarehouseId = $this->warehouseCategories()->value('id');

        $validated = $request->validate([
            'code' => 'required|unique:materials,code,' . $id,
            'name' => 'required',
            'category_id' => 'required|exists:categories,id',
            'warehouse_category_id' => 'nullable|exists:categories,id',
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

        DB::transaction(function () use ($material, $validated, $request, $defaultWarehouseId) {
            $oldStock = (float) $material->stok;
            $newStock = (float) $validated['stok'];
            $diff = $newStock - $oldStock;

            $materialData = collect($validated)->except('reference_price')->toArray();
            $materialData['warehouse_category_id'] = $validated['warehouse_category_id']
                ?? $material->warehouse_category_id
                ?? $defaultWarehouseId;

            $material->update($materialData);
            $this->syncHargaAcuan($material->id, $request->input('reference_price'), true);

            if ($diff != 0) {
                $unitPrice = (float) ($request->input('reference_price') ?? 0);
                $qty = abs($diff);

                DB::table('inventory_transactions')->insert([
                    'material_id' => $material->id,
                    'supplier_id' => null,
                    'type' => $diff > 0 ? 'in' : 'out',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $qty * $unitPrice,
                    'transaction_date' => now()->toDateString(),
                    'reference_number' => (string) Str::uuid(),
                    'notes' => 'Penyesuaian stok dari edit material',
                ]);
            }
        });

        return redirect()
            ->route('inventori.index')
            ->with('success', 'Data material berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $material = Material::findOrFail($id);
        $material->delete();

        return redirect()
            ->route('inventori.index')
            ->with('success', 'Material berhasil dihapus!');
    }
}