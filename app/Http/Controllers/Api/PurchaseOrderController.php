<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function __construct()
    {
        // Temporarily disable auth middleware for testing
        // $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'branch', 'creator', 'approver', 'items.product']);
        // Temporarily remove branch filtering for testing
        // ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('po_number', 'like', "%{$searchTerm}%")
                    ->orWhereHas('supplier', function ($subQ) use ($searchTerm) {
                        $subQ->where('name', 'like', "%{$searchTerm}%");
                    });
            });
        }

        // Status filter
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Supplier filter
        if ($request->has('supplier_id') && $request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }

        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('po_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('po_date', '<=', $request->date_to);
        }

        $purchaseOrders = $query->latest()->paginate(15);
        return response()->json($purchaseOrders);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'po_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date|after:po_date',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity_ordered' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate supplier belongs to user's branch
        $supplier = Supplier::findOrFail($request->supplier_id);
        // Temporarily remove branch validation for testing
        // if ($supplier->branch_id !== auth()->user()->branch_id) {
        //     return response()->json(['message' => 'Invalid supplier'], 422);
        // }

        DB::beginTransaction();
        try {
            // Temporarily hardcode branch for testing
            $branchCode = 'HO'; // Default to HO branch
            $branchId = 1; // Default to branch ID 1
            $userId = 1; // Default to user ID 1

            $poNumber = PurchaseOrder::generatePONumber($branchCode);

            $purchaseOrder = PurchaseOrder::create([
                'po_number' => $poNumber,
                'supplier_id' => $request->supplier_id,
                'branch_id' => $branchId,
                'created_by' => $userId,
                'po_date' => $request->po_date,
                'expected_delivery_date' => $request->expected_delivery_date,
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions,
                'status' => 'draft',
            ]);

            // Create purchase order items
            foreach ($request->items as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);

                // Calculate total price before creating the item
                $discountPercentage = $itemData['discount_percentage'] ?? 0;
                $subtotal = $itemData['quantity_ordered'] * $itemData['unit_price'];
                $discountAmount = $subtotal * ($discountPercentage / 100);
                $totalPrice = $subtotal - $discountAmount;

                $item = PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $itemData['product_id'],
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit' => $product->unit,
                    'quantity_ordered' => $itemData['quantity_ordered'],
                    'unit_price' => $itemData['unit_price'],
                    'discount_percentage' => $discountPercentage,
                    'total_price' => $totalPrice,
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            $purchaseOrder->updateTotals();

            DB::commit();
            return response()->json([
                'message' => 'Purchase order created successfully',
                'purchase_order' => $purchaseOrder->load(['supplier', 'items.product'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create purchase order', 'error' => $e->getMessage()], 500);
        }
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        // Ensure purchase order belongs to user's branch
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($purchaseOrder->load([
            'supplier',
            'branch',
            'creator',
            'approver',
            'items.product',
            'goodsReceipts'
        ]));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        // Ensure purchase order belongs to user's branch
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow updates for draft purchase orders
        if ($purchaseOrder->status !== 'draft') {
            return response()->json(['message' => 'Can only update draft purchase orders'], 422);
        }

        $validator = Validator::make($request->all(), [
            'supplier_id' => 'required|exists:suppliers,id',
            'po_date' => 'required|date',
            'expected_delivery_date' => 'nullable|date|after:po_date',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity_ordered' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
            'items.*.notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->update([
                'supplier_id' => $request->supplier_id,
                'po_date' => $request->po_date,
                'expected_delivery_date' => $request->expected_delivery_date,
                'notes' => $request->notes,
                'terms_conditions' => $request->terms_conditions,
            ]);

            // Delete existing items and create new ones
            $purchaseOrder->items()->delete();

            foreach ($request->items as $itemData) {
                $product = Product::findOrFail($itemData['product_id']);

                $item = PurchaseOrderItem::create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $itemData['product_id'],
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit' => $product->unit,
                    'quantity_ordered' => $itemData['quantity_ordered'],
                    'unit_price' => $itemData['unit_price'],
                    'discount_percentage' => $itemData['discount_percentage'] ?? 0,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                $item->updateTotalPrice();
            }

            $purchaseOrder->updateTotals();

            DB::commit();
            return response()->json([
                'message' => 'Purchase order updated successfully',
                'purchase_order' => $purchaseOrder->load(['supplier', 'items.product'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update purchase order', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        // Ensure purchase order belongs to user's branch
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow deletion of draft purchase orders
        if ($purchaseOrder->status !== 'draft') {
            return response()->json(['message' => 'Can only delete draft purchase orders'], 422);
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->delete();
            DB::commit();
            return response()->json(['message' => 'Purchase order deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to delete purchase order', 'error' => $e->getMessage()], 500);
        }
    }

    public function submitForApproval(PurchaseOrder $purchaseOrder)
    {
        // Ensure purchase order belongs to user's branch
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($purchaseOrder->status !== 'draft') {
            return response()->json(['message' => 'Can only submit draft purchase orders for approval'], 422);
        }

        if ($purchaseOrder->items()->count() === 0) {
            return response()->json(['message' => 'Purchase order must have at least one item'], 422);
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->update(['status' => 'pending_approval']);
            DB::commit();
            return response()->json(['message' => 'Purchase order submitted for approval'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to submit purchase order', 'error' => $e->getMessage()], 500);
        }
    }

    public function approve(PurchaseOrder $purchaseOrder)
    {
        // Ensure purchase order belongs to user's branch
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$purchaseOrder->canBeApproved()) {
            return response()->json(['message' => 'Purchase order cannot be approved'], 422);
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->approve(auth()->id());
            DB::commit();
            return response()->json(['message' => 'Purchase order approved successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to approve purchase order', 'error' => $e->getMessage()], 500);
        }
    }

    public function send(PurchaseOrder $purchaseOrder)
    {
        // Ensure purchase order belongs to user's branch
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$purchaseOrder->canBeSent()) {
            return response()->json(['message' => 'Purchase order cannot be sent'], 422);
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->send();
            DB::commit();
            return response()->json(['message' => 'Purchase order sent successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to send purchase order', 'error' => $e->getMessage()], 500);
        }
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        // Ensure purchase order belongs to user's branch
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$purchaseOrder->canBeCancelled()) {
            return response()->json(['message' => 'Purchase order cannot be cancelled'], 422);
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->cancel();
            DB::commit();
            return response()->json(['message' => 'Purchase order cancelled successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to cancel purchase order', 'error' => $e->getMessage()], 500);
        }
    }

    public function statistics(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $totalPOs = PurchaseOrder::where('branch_id', $branchId)->count();
        $draftPOs = PurchaseOrder::where('branch_id', $branchId)->where('status', 'draft')->count();
        $pendingApprovalPOs = PurchaseOrder::where('branch_id', $branchId)->where('status', 'pending_approval')->count();
        $approvedPOs = PurchaseOrder::where('branch_id', $branchId)->where('status', 'approved')->count();
        $sentPOs = PurchaseOrder::where('branch_id', $branchId)->where('status', 'sent')->count();
        $receivedPOs = PurchaseOrder::where('branch_id', $branchId)->where('status', 'received')->count();
        $cancelledPOs = PurchaseOrder::where('branch_id', $branchId)->where('status', 'cancelled')->count();

        $totalAmount = PurchaseOrder::where('branch_id', $branchId)
            ->whereBetween('po_date', [$dateFrom, $dateTo])
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        return response()->json([
            'total_pos' => $totalPOs,
            'draft_pos' => $draftPOs,
            'pending_approval_pos' => $pendingApprovalPOs,
            'approved_pos' => $approvedPOs,
            'sent_pos' => $sentPOs,
            'received_pos' => $receivedPOs,
            'cancelled_pos' => $cancelledPOs,
            'total_amount' => round($totalAmount, 2),
        ]);
    }
}
