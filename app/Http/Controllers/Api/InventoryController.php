<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InventoryController extends Controller
{
    /**
     * Display a listing of products
     */
    public function index(Request $request)
    {
        $query = Product::with(['category', 'branch'])
            ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('sku', 'like', "%{$searchTerm}%")
                    ->orWhere('barcode', 'like', "%{$searchTerm}%");
            });
        }

        // Category filter
        if ($request->has('category_id') && $request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Stock status filter
        if ($request->has('stock_status') && $request->stock_status !== 'all') {
            switch ($request->stock_status) {
                case 'in_stock':
                    $query->where('current_stock', '>', 0);
                    break;
                case 'low_stock':
                    $query->whereColumn('current_stock', '<=', 'min_stock_alert');
                    break;
                case 'out_of_stock':
                    $query->where('current_stock', '=', 0);
                    break;
            }
        }

        $products = $query->orderBy('name', 'asc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $products->items(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Store a newly created product
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku,NULL,id,branch_id,' . auth()->user()->branch_id,
            'barcode' => 'nullable|string|max:100|unique:products,barcode',
            'category_id' => 'required|exists:product_categories,id',
            'description' => 'nullable|string|max:1000',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'current_stock' => 'required|integer|min:0',
            'min_stock_alert' => 'required|integer|min:0',
            'unit' => 'required|string|max:50',
            'supplier' => 'nullable|string|max:255',
            'expiry_date' => 'nullable|date|after:today',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $product = Product::create([
                'name' => $request->name,
                'sku' => $request->sku,
                'barcode' => $request->barcode,
                'category_id' => $request->category_id,
                'branch_id' => auth()->user()->branch_id,
                'description' => $request->description,
                'purchase_price' => $request->purchase_price,
                'sale_price' => $request->sale_price,
                'current_stock' => $request->current_stock,
                'min_stock_alert' => $request->min_stock_alert,
                'unit' => $request->unit,
                'supplier' => $request->supplier,
                'expiry_date' => $request->expiry_date,
                'notes' => $request->notes,
                'is_active' => true,
            ]);

            // Create initial stock movement
            if ($request->current_stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'branch_id' => auth()->user()->branch_id,
                    'movement_type' => 'initial_stock',
                    'quantity' => $request->current_stock,
                    'reference_type' => 'product_creation',
                    'reference_id' => $product->id,
                    'notes' => 'Initial stock from product creation',
                    'processed_by' => auth()->id(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil dibuat',
                'data' => $product->load(['category', 'branch']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat produk',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified product
     */
    public function show(string $id)
    {
        $product = Product::with(['category', 'branch', 'stockMovements'])
            ->where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $product,
        ]);
    }

    /**
     * Update the specified product
     */
    public function update(Request $request, string $id)
    {
        $product = Product::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku,' . $id . ',id,branch_id,' . auth()->user()->branch_id,
            'barcode' => 'nullable|string|max:100|unique:products,barcode,' . $id,
            'category_id' => 'required|exists:product_categories,id',
            'description' => 'nullable|string|max:1000',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'current_stock' => 'required|integer|min:0',
            'min_stock_alert' => 'required|integer|min:0',
            'unit' => 'required|string|max:50',
            'supplier' => 'nullable|string|max:255',
            'expiry_date' => 'nullable|date|after:today',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $product->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui',
            'data' => $product->load(['category', 'branch']),
        ]);
    }

    /**
     * Remove the specified product
     */
    public function destroy(string $id)
    {
        $product = Product::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        // Check if product has transactions
        $hasTransactions = StockMovement::where('product_id', $product->id)
            ->where('movement_type', '!=', 'initial_stock')
            ->exists();

        if ($hasTransactions) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak dapat dihapus karena memiliki riwayat transaksi',
            ], 422);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil dihapus',
        ]);
    }

    /**
     * Get inventory statistics
     */
    public function statistics()
    {
        $branchId = auth()->user()->branch_id;

        $stats = [
            'total_products' => Product::where('branch_id', $branchId)->count(),
            'total_value' => Product::where('branch_id', $branchId)
                ->sum(DB::raw('current_stock * purchase_price')),
            'low_stock_products' => Product::where('branch_id', $branchId)
                ->whereColumn('current_stock', '<=', 'min_stock_alert')
                ->count(),
            'out_of_stock_products' => Product::where('branch_id', $branchId)
                ->where('current_stock', 0)
                ->count(),
            'expiring_soon' => Product::where('branch_id', $branchId)
                ->where('expiry_date', '<=', now()->addDays(30))
                ->where('expiry_date', '>', now())
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get stock movements for a product
     */
    public function stockMovements(string $id)
    {
        $product = Product::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $movements = StockMovement::with(['processedBy'])
            ->where('product_id', $product->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $movements->items(),
            'pagination' => [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'per_page' => $movements->perPage(),
                'total' => $movements->total(),
            ],
        ]);
    }

    /**
     * Adjust stock
     */
    public function adjustStock(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'adjustment_type' => 'required|in:increase,decrease',
            'quantity' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $product = Product::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        DB::beginTransaction();
        try {
            $quantity = $request->adjustment_type === 'increase'
                ? $request->quantity
                : -$request->quantity;

            $newStock = $product->current_stock + $quantity;

            if ($newStock < 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stok tidak mencukupi untuk penyesuaian ini',
                ], 422);
            }

            // Update product stock
            $product->update(['current_stock' => $newStock]);

            // Create stock movement
            StockMovement::create([
                'product_id' => $product->id,
                'branch_id' => auth()->user()->branch_id,
                'movement_type' => 'stock_adjustment',
                'quantity' => $quantity,
                'reference_type' => 'manual_adjustment',
                'reference_id' => $product->id,
                'notes' => $request->notes ?: $request->reason,
                'processed_by' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Stok berhasil disesuaikan',
                'data' => $product->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyesuaikan stok',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
