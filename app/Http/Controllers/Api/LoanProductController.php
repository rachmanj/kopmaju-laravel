<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoanProduct;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class LoanProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = LoanProduct::query();

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('name')->paginate(15);

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:loan_products',
            'description' => 'nullable|string',
            'type' => ['required', Rule::in(['regular', 'productive', 'emergency'])],
            'min_amount' => 'required|numeric|min:0',
            'max_amount' => 'required|numeric|min:0|gte:min_amount',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => ['required', Rule::in(['flat_rate', 'declining_balance'])],
            'min_term_months' => 'required|integer|min:1',
            'max_term_months' => 'required|integer|min:1|gte:min_term_months',
            'installment_frequency' => ['required', Rule::in(['weekly', 'monthly', 'quarterly'])],
            'processing_fee_rate' => 'nullable|numeric|min:0|max:100',
            'late_payment_penalty_rate' => 'nullable|numeric|min:0|max:100',
            'requires_guarantor' => 'boolean',
            'requires_collateral' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $product = LoanProduct::create($validated);

        return response()->json([
            'message' => 'Loan product created successfully',
            'data' => $product,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(LoanProduct $loanProduct): JsonResponse
    {
        return response()->json([
            'data' => $loanProduct,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LoanProduct $loanProduct): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|max:50|unique:loan_products,code,' . $loanProduct->id,
            'description' => 'nullable|string',
            'type' => ['sometimes', Rule::in(['regular', 'productive', 'emergency'])],
            'min_amount' => 'sometimes|numeric|min:0',
            'max_amount' => 'sometimes|numeric|min:0|gte:min_amount',
            'interest_rate' => 'sometimes|numeric|min:0|max:100',
            'interest_type' => ['sometimes', Rule::in(['flat_rate', 'declining_balance'])],
            'min_term_months' => 'sometimes|integer|min:1',
            'max_term_months' => 'sometimes|integer|min:1|gte:min_term_months',
            'installment_frequency' => ['sometimes', Rule::in(['weekly', 'monthly', 'quarterly'])],
            'processing_fee_rate' => 'nullable|numeric|min:0|max:100',
            'late_payment_penalty_rate' => 'nullable|numeric|min:0|max:100',
            'requires_guarantor' => 'boolean',
            'requires_collateral' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $loanProduct->update($validated);

        return response()->json([
            'message' => 'Loan product updated successfully',
            'data' => $loanProduct,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LoanProduct $loanProduct): JsonResponse
    {
        $loanProduct->delete();

        return response()->json([
            'message' => 'Loan product deleted successfully',
        ]);
    }
}
