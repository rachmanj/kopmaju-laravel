<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class GoodsReceiptController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        $query = GoodsReceipt::with(['supplier', 'branch', 'receiver', 'verifier', 'purchaseOrder'])
            ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('grn_number', 'like', "%{$searchTerm}%")
                    ->orWhereHas('supplier', function ($subQ) use ($searchTerm) {
                        $subQ->where('name', 'like', "%{$searchTerm}%");
                    })
                    ->orWhereHas('purchaseOrder', function ($subQ) use ($searchTerm) {
                        $subQ->where('po_number', 'like', "%{$searchTerm}%");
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
            $query->whereDate('receipt_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('receipt_date', '<=', $request->date_to);
        }

        $goodsReceipts = $query->latest()->paginate(15);
        return response()->json($goodsReceipts);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'receipt_date' => 'required|date',
            'delivery_note_number' => 'nullable|string|max:255',
            'invoice_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity_received' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate purchase order belongs to user's branch
        $purchaseOrder = PurchaseOrder::findOrFail($request->purchase_order_id);
        if ($purchaseOrder->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Invalid purchase order'], 422);
        }

        DB::beginTransaction();
        try {
            $grnNumber = GoodsReceipt::generateGRNNumber(auth()->user()->branch->code);

            $goodsReceipt = GoodsReceipt::create([
                'grn_number' => $grnNumber,
                'purchase_order_id' => $request->purchase_order_id,
                'supplier_id' => $purchaseOrder->supplier_id,
                'branch_id' => auth()->user()->branch_id,
                'received_by' => auth()->id(),
                'receipt_date' => $request->receipt_date,
                'delivery_note_number' => $request->delivery_note_number,
                'invoice_number' => $request->invoice_number,
                'notes' => $request->notes,
                'status' => 'received',
            ]);

            $subtotal = 0;
            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                $totalPrice = $item['quantity_received'] * $item['unit_price'];
                $subtotal += $totalPrice;

                GoodsReceiptItem::create([
                    'goods_receipt_id' => $goodsReceipt->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'unit' => $product->unit,
                    'quantity_received' => $item['quantity_received'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $totalPrice,
                    'notes' => $item['notes'],
                ]);

                // Update stock
                $product->increment('current_stock', $item['quantity_received']);

                // Create stock movement record
                StockMovement::create([
                    'product_id' => $product->id,
                    'branch_id' => auth()->user()->branch_id,
                    'movement_type' => 'in',
                    'quantity' => $item['quantity_received'],
                    'reference_type' => 'goods_receipt',
                    'reference_id' => $goodsReceipt->id,
                    'notes' => "Goods receipt: {$grnNumber}",
                ]);
            }

            $taxAmount = $subtotal * 0.11; // 11% VAT
            $totalAmount = $subtotal + $taxAmount;

            $goodsReceipt->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Goods receipt created successfully',
                'goods_receipt' => $goodsReceipt->load(['supplier', 'branch', 'receiver', 'purchaseOrder'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create goods receipt', 'error' => $e->getMessage()], 500);
        }
    }

    public function show(GoodsReceipt $goodsReceipt)
    {
        // Ensure goods receipt belongs to user's branch
        if ($goodsReceipt->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($goodsReceipt->load([
            'supplier', 'branch', 'receiver', 'verifier', 'purchaseOrder', 'items.product'
        ]));
    }

    public function update(Request $request, GoodsReceipt $goodsReceipt)
    {
        // Ensure goods receipt belongs to user's branch
        if ($goodsReceipt->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow editing if status is draft
        if ($goodsReceipt->status !== 'draft') {
            return response()->json(['message' => 'Cannot edit goods receipt that is not in draft status'], 422);
        }

        $validator = Validator::make($request->all(), [
            'receipt_date' => 'required|date',
            'delivery_note_number' => 'nullable|string|max:255',
            'invoice_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $goodsReceipt->update($request->all());
            DB::commit();
            return response()->json([
                'message' => 'Goods receipt updated successfully',
                'goods_receipt' => $goodsReceipt->load(['supplier', 'branch', 'receiver'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update goods receipt', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(GoodsReceipt $goodsReceipt)
    {
        // Ensure goods receipt belongs to user's branch
        if ($goodsReceipt->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow deletion if status is draft
        if ($goodsReceipt->status !== 'draft') {
            return response()->json(['message' => 'Cannot delete goods receipt that is not in draft status'], 422);
        }

        DB::beginTransaction();
        try {
            // Reverse stock movements
            foreach ($goodsReceipt->items as $item) {
                $product = $item->product;
                $product->decrement('current_stock', $item->quantity_received);

                // Update stock movement record
                StockMovement::where('reference_type', 'goods_receipt')
                    ->where('reference_id', $goodsReceipt->id)
                    ->delete();
            }

            $goodsReceipt->delete();
            DB::commit();
            return response()->json(['message' => 'Goods receipt deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to delete goods receipt', 'error' => $e->getMessage()], 500);
        }
    }

    public function verify(Request $request, GoodsReceipt $goodsReceipt)
    {
        // Ensure goods receipt belongs to user's branch
        if ($goodsReceipt->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$goodsReceipt->canBeVerified()) {
            return response()->json(['message' => 'Goods receipt cannot be verified'], 422);
        }

        DB::beginTransaction();
        try {
            $goodsReceipt->verify(auth()->id());

            // Update purchase order items with received quantities
            foreach ($goodsReceipt->items as $item) {
                $poItem = PurchaseOrderItem::where('purchase_order_id', $goodsReceipt->purchase_order_id)
                    ->where('product_id', $item->product_id)
                    ->first();

                if ($poItem) {
                    $poItem->increment('quantity_received', $item->quantity_received);
                }
            }

            // Update purchase order status
            $purchaseOrder = $goodsReceipt->purchaseOrder;
            $totalOrdered = $purchaseOrder->items->sum('quantity_ordered');
            $totalReceived = $purchaseOrder->items->sum('quantity_received');

            if ($totalReceived >= $totalOrdered) {
                $purchaseOrder->update(['status' => 'received']);
            } else {
                $purchaseOrder->update(['status' => 'partially_received']);
            }

            DB::commit();
            return response()->json([
                'message' => 'Goods receipt verified successfully',
                'goods_receipt' => $goodsReceipt->load(['supplier', 'branch', 'receiver', 'verifier'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to verify goods receipt', 'error' => $e->getMessage()], 500);
        }
    }

    public function reject(Request $request, GoodsReceipt $goodsReceipt)
    {
        // Ensure goods receipt belongs to user's branch
        if ($goodsReceipt->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (!$goodsReceipt->canBeRejected()) {
            return response()->json(['message' => 'Goods receipt cannot be rejected'], 422);
        }

        DB::beginTransaction();
        try {
            $goodsReceipt->reject($request->rejection_reason);

            // Reverse stock movements
            foreach ($goodsReceipt->items as $item) {
                $product = $item->product;
                $product->decrement('current_stock', $item->quantity_received);

                // Remove stock movement record
                StockMovement::where('reference_type', 'goods_receipt')
                    ->where('reference_id', $goodsReceipt->id)
                    ->delete();
            }

            DB::commit();
            return response()->json([
                'message' => 'Goods receipt rejected successfully',
                'goods_receipt' => $goodsReceipt->load(['supplier', 'branch', 'receiver'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to reject goods receipt', 'error' => $e->getMessage()], 500);
        }
    }

    public function statistics(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $totalGRNs = GoodsReceipt::where('branch_id', $branchId)->count();
        $draftGRNs = GoodsReceipt::where('branch_id', $branchId)->where('status', 'draft')->count();
        $receivedGRNs = GoodsReceipt::where('branch_id', $branchId)->where('status', 'received')->count();
        $verifiedGRNs = GoodsReceipt::where('branch_id', $branchId)->where('status', 'verified')->count();
        $rejectedGRNs = GoodsReceipt::where('branch_id', $branchId)->where('status', 'rejected')->count();

        $totalAmount = GoodsReceipt::where('branch_id', $branchId)
            ->whereBetween('receipt_date', [$dateFrom, $dateTo])
            ->where('status', '!=', 'rejected')
            ->sum('total_amount');

        return response()->json([
            'total_grns' => $totalGRNs,
            'draft_grns' => $draftGRNs,
            'received_grns' => $receivedGRNs,
            'verified_grns' => $verifiedGRNs,
            'rejected_grns' => $rejectedGRNs,
            'total_amount' => round($totalAmount, 2),
        ]);
    }
}
