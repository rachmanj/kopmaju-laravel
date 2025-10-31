<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consignor;
use App\Models\Consignment;
use App\Models\ConsignmentItem;
use App\Models\ConsignmentSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ConsignmentController extends Controller
{
    /**
     * Display a listing of consignments
     */
    public function index(Request $request)
    {
        $query = Consignment::with(['consignor', 'items', 'sales'])
            ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('consignment_number', 'like', "%{$searchTerm}%")
                    ->orWhereHas('consignor', function ($consignorQuery) use ($searchTerm) {
                        $consignorQuery->where('name', 'like', "%{$searchTerm}%")
                            ->orWhere('company_name', 'like', "%{$searchTerm}%");
                    });
            });
        }

        // Status filter
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Consignor filter
        if ($request->has('consignor_id') && $request->consignor_id) {
            $query->where('consignor_id', $request->consignor_id);
        }

        $consignments = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $consignments->items(),
            'pagination' => [
                'current_page' => $consignments->currentPage(),
                'last_page' => $consignments->lastPage(),
                'per_page' => $consignments->perPage(),
                'total' => $consignments->total(),
            ],
        ]);
    }

    /**
     * Store a newly created consignment
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'consignor_id' => 'required|exists:consignors,id',
            'consignment_date' => 'required|date',
            'expected_return_date' => 'required|date|after:consignment_date',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.total_value' => 'required|numeric|min:0',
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
            // Generate consignment number
            $consignmentNumber = $this->generateConsignmentNumber();

            // Create consignment
            $consignment = Consignment::create([
                'consignment_number' => $consignmentNumber,
                'consignor_id' => $request->consignor_id,
                'branch_id' => auth()->user()->branch_id,
                'consignment_date' => $request->consignment_date,
                'expected_return_date' => $request->expected_return_date,
                'commission_rate' => $request->commission_rate,
                'total_value' => collect($request->items)->sum('total_value'),
                'status' => 'active',
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            // Create consignment items
            foreach ($request->items as $itemData) {
                ConsignmentItem::create([
                    'consignment_id' => $consignment->id,
                    'product_name' => $itemData['product_name'],
                    'description' => $itemData['description'],
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'total_value' => $itemData['total_value'],
                    'remaining_quantity' => $itemData['quantity'],
                    'status' => 'available',
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Konsinyasi berhasil dibuat',
                'data' => $consignment->load(['consignor', 'items']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat konsinyasi',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified consignment
     */
    public function show(string $id)
    {
        $consignment = Consignment::with(['consignor', 'items', 'sales'])
            ->where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $consignment,
        ]);
    }

    /**
     * Update the specified consignment
     */
    public function update(Request $request, string $id)
    {
        $consignment = Consignment::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        if ($consignment->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Konsinyasi tidak dapat diubah karena sudah tidak aktif',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'expected_return_date' => 'required|date|after:consignment_date',
            'commission_rate' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $consignment->update($request->only(['expected_return_date', 'commission_rate', 'notes']));

        return response()->json([
            'success' => true,
            'message' => 'Konsinyasi berhasil diperbarui',
            'data' => $consignment->load(['consignor', 'items']),
        ]);
    }

    /**
     * Remove the specified consignment
     */
    public function destroy(string $id)
    {
        $consignment = Consignment::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        if ($consignment->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Konsinyasi tidak dapat dihapus karena sudah tidak aktif',
            ], 422);
        }

        // Check if there are any sales
        if ($consignment->sales()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Konsinyasi tidak dapat dihapus karena memiliki riwayat penjualan',
            ], 422);
        }

        $consignment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Konsinyasi berhasil dihapus',
        ]);
    }

    /**
     * Complete consignment (return unsold items)
     */
    public function complete(Request $request, string $id)
    {
        $consignment = Consignment::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        if ($consignment->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Konsinyasi sudah tidak aktif',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'return_date' => 'required|date',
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
            // Update consignment status
            $consignment->update([
                'status' => 'completed',
                'return_date' => $request->return_date,
                'notes' => $request->notes ?: $consignment->notes,
            ]);

            // Update remaining items status
            $consignment->items()->where('status', 'available')->update([
                'status' => 'returned',
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Konsinyasi berhasil diselesaikan',
                'data' => $consignment->fresh(['consignor', 'items']),
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyelesaikan konsinyasi',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get consignment statistics
     */
    public function statistics()
    {
        $branchId = auth()->user()->branch_id;

        $stats = [
            'total_consignments' => Consignment::where('branch_id', $branchId)->count(),
            'active_consignments' => Consignment::where('branch_id', $branchId)->where('status', 'active')->count(),
            'completed_consignments' => Consignment::where('branch_id', $branchId)->where('status', 'completed')->count(),
            'total_consignors' => Consignor::where('branch_id', $branchId)->count(),
            'total_commission_earned' => ConsignmentSale::whereHas('consignment', function ($query) use ($branchId) {
                $query->where('branch_id', $branchId);
            })->sum(DB::raw('sale_amount * commission_rate / 100')),
            'overdue_consignments' => Consignment::where('branch_id', $branchId)
                ->where('status', 'active')
                ->where('expected_return_date', '<', now())
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Generate consignment number
     */
    private function generateConsignmentNumber(): string
    {
        $branch = auth()->user()->branch;
        $prefix = $branch->code . 'CONS' . now()->format('Ym');
        $lastConsignment = Consignment::where('consignment_number', 'like', $prefix . '%')->latest()->first();
        $nextNumber = $lastConsignment ? (int) substr($lastConsignment->consignment_number, -4) + 1 : 1;
        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
