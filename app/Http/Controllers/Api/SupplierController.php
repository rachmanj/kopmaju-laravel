<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function __construct()
    {
        // Temporarily disable auth middleware for testing
        // $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        $query = Supplier::with(['branch']);
        // Temporarily remove branch filtering for testing
        // ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('supplier_code', 'like', "%{$searchTerm}%")
                    ->orWhere('contact_person', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%");
            });
        }

        // Status filter
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // City filter
        if ($request->has('city') && $request->city) {
            $query->where('city', $request->city);
        }

        $suppliers = $query->latest()->paginate(15);
        return response()->json($suppliers);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'tax_number' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:255',
            'bank_account' => 'nullable|string|max:50',
            'bank_account_holder' => 'nullable|string|max:255',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_terms_days' => 'nullable|integer|min:1|max:365',
            'status' => 'nullable|in:active,inactive,suspended',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $supplierCode = Supplier::generateSupplierCode(auth()->user()->branch->code);

            $supplier = Supplier::create([
                'supplier_code' => $supplierCode,
                'name' => $request->name,
                'contact_person' => $request->contact_person,
                'email' => $request->email,
                'phone' => $request->phone,
                'address' => $request->address,
                'city' => $request->city,
                'province' => $request->province,
                'postal_code' => $request->postal_code,
                'tax_number' => $request->tax_number,
                'bank_name' => $request->bank_name,
                'bank_account' => $request->bank_account,
                'bank_account_holder' => $request->bank_account_holder,
                'credit_limit' => $request->credit_limit,
                'payment_terms_days' => $request->payment_terms_days ?? 30,
                'status' => $request->status ?? 'active',
                'notes' => $request->notes,
                'branch_id' => auth()->user()->branch_id,
            ]);

            DB::commit();
            return response()->json(['message' => 'Supplier created successfully', 'supplier' => $supplier->load('branch')], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create supplier', 'error' => $e->getMessage()], 500);
        }
    }

    public function show(Supplier $supplier)
    {
        // Ensure supplier belongs to user's branch
        if ($supplier->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($supplier->load(['branch', 'purchaseOrders', 'goodsReceipts']));
    }

    public function update(Request $request, Supplier $supplier)
    {
        // Ensure supplier belongs to user's branch
        if ($supplier->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:10',
            'tax_number' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:255',
            'bank_account' => 'nullable|string|max:50',
            'bank_account_holder' => 'nullable|string|max:255',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_terms_days' => 'nullable|integer|min:1|max:365',
            'status' => 'nullable|in:active,inactive,suspended',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $supplier->update($request->all());
            DB::commit();
            return response()->json(['message' => 'Supplier updated successfully', 'supplier' => $supplier->load('branch')], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update supplier', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(Supplier $supplier)
    {
        // Ensure supplier belongs to user's branch
        if ($supplier->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Check if supplier has purchase orders
        if ($supplier->purchaseOrders()->count() > 0) {
            return response()->json(['message' => 'Cannot delete supplier with existing purchase orders'], 422);
        }

        DB::beginTransaction();
        try {
            $supplier->delete();
            DB::commit();
            return response()->json(['message' => 'Supplier deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to delete supplier', 'error' => $e->getMessage()], 500);
        }
    }

    public function statistics(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $totalSuppliers = Supplier::where('branch_id', $branchId)->count();
        $activeSuppliers = Supplier::where('branch_id', $branchId)->where('status', 'active')->count();
        $inactiveSuppliers = Supplier::where('branch_id', $branchId)->where('status', 'inactive')->count();
        $suspendedSuppliers = Supplier::where('branch_id', $branchId)->where('status', 'suspended')->count();

        $totalPurchaseAmount = Supplier::where('branch_id', $branchId)
            ->with('purchaseOrders')
            ->get()
            ->sum(function ($supplier) use ($dateFrom, $dateTo) {
                return $supplier->purchaseOrders()
                    ->whereBetween('po_date', [$dateFrom, $dateTo])
                    ->where('status', '!=', 'cancelled')
                    ->sum('total_amount');
            });

        return response()->json([
            'total_suppliers' => $totalSuppliers,
            'active_suppliers' => $activeSuppliers,
            'inactive_suppliers' => $inactiveSuppliers,
            'suspended_suppliers' => $suspendedSuppliers,
            'total_purchase_amount' => round($totalPurchaseAmount, 2),
        ]);
    }
}
