<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consignor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ConsignorController extends Controller
{
    /**
     * Display a listing of consignors
     */
    public function index(Request $request)
    {
        $query = Consignor::where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('company_name', 'like', "%{$searchTerm}%")
                    ->orWhere('email', 'like', "%{$searchTerm}%")
                    ->orWhere('phone', 'like', "%{$searchTerm}%");
            });
        }

        // Status filter
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $consignors = $query->orderBy('name', 'asc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $consignors->items(),
            'pagination' => [
                'current_page' => $consignors->currentPage(),
                'last_page' => $consignors->lastPage(),
                'per_page' => $consignors->perPage(),
                'total' => $consignors->total(),
            ],
        ]);
    }

    /**
     * Store a newly created consignor
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:1000',
            'contact_person' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'bank_account' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $consignor = Consignor::create([
            'name' => $request->name,
            'company_name' => $request->company_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'contact_person' => $request->contact_person,
            'tax_id' => $request->tax_id,
            'bank_account' => $request->bank_account,
            'notes' => $request->notes,
            'branch_id' => auth()->user()->branch_id,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Konsinyor berhasil dibuat',
            'data' => $consignor,
        ], 201);
    }

    /**
     * Display the specified consignor
     */
    public function show(string $id)
    {
        $consignor = Consignor::with(['consignments', 'consignments.items', 'consignments.sales'])
            ->where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $consignor,
        ]);
    }

    /**
     * Update the specified consignor
     */
    public function update(Request $request, string $id)
    {
        $consignor = Consignor::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:1000',
            'contact_person' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'bank_account' => 'nullable|string|max:100',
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

        $consignor->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Konsinyor berhasil diperbarui',
            'data' => $consignor,
        ]);
    }

    /**
     * Remove the specified consignor
     */
    public function destroy(string $id)
    {
        $consignor = Consignor::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        // Check if consignor has active consignments
        if ($consignor->consignments()->where('status', 'active')->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Konsinyor tidak dapat dihapus karena memiliki konsinyasi aktif',
            ], 422);
        }

        $consignor->delete();

        return response()->json([
            'success' => true,
            'message' => 'Konsinyor berhasil dihapus',
        ]);
    }

    /**
     * Get consignor statistics
     */
    public function statistics(string $id)
    {
        $consignor = Consignor::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $stats = [
            'total_consignments' => $consignor->consignments()->count(),
            'active_consignments' => $consignor->consignments()->where('status', 'active')->count(),
            'completed_consignments' => $consignor->consignments()->where('status', 'completed')->count(),
            'total_items_consigned' => $consignor->consignments()->withCount('items')->get()->sum('items_count'),
            'total_value_consigned' => $consignor->consignments()->sum('total_value'),
            'total_commission_earned' => $consignor->consignments()->with('sales')->get()->sum(function ($consignment) {
                return $consignment->sales->sum(function ($sale) use ($consignment) {
                    return $sale->sale_amount * $consignment->commission_rate / 100;
                });
            }),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
