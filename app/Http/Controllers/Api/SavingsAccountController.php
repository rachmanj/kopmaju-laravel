<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SavingsAccount;
use App\Models\SavingsType;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class SavingsAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SavingsAccount::with(['member', 'savingsType', 'branch']);

        // Filter by branch if user is not super admin
        if (!auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('account_number', 'like', "%{$search}%")
                    ->orWhereHas('member', function ($memberQuery) use ($search) {
                        $memberQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('member_number', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Filter by savings type
        if ($request->has('savings_type_id')) {
            $query->where('savings_type_id', $request->get('savings_type_id'));
        }

        // Filter by branch
        if ($request->has('branch_id') && auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', $request->get('branch_id'));
        }

        $accounts = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Savings accounts retrieved successfully',
            'data' => $accounts->items(),
            'pagination' => [
                'current_page' => $accounts->currentPage(),
                'last_page' => $accounts->lastPage(),
                'per_page' => $accounts->perPage(),
                'total' => $accounts->total(),
                'from' => $accounts->firstItem(),
                'to' => $accounts->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'member_id' => 'required|exists:members,id',
            'savings_type_id' => 'required|exists:savings_types,id',
            'opening_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $member = Member::findOrFail($request->member_id);
        $savingsType = SavingsType::findOrFail($request->savings_type_id);

        // Check if user can access this member
        if (!auth()->user()->isSuperAdmin() && $member->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this member'
            ], 403);
        }

        // Check if member already has this type of savings account
        $existingAccount = SavingsAccount::where('member_id', $member->id)
            ->where('savings_type_id', $savingsType->id)
            ->where('status', '!=', 'closed')
            ->first();

        if ($existingAccount) {
            return response()->json([
                'success' => false,
                'message' => 'Member already has this type of savings account'
            ], 422);
        }

        $accountNumber = SavingsAccount::generateAccountNumber($member->branch->code, $savingsType->code);

        $account = SavingsAccount::create([
            'account_number' => $accountNumber,
            'member_id' => $member->id,
            'savings_type_id' => $savingsType->id,
            'branch_id' => $member->branch_id,
            'current_balance' => 0,
            'available_balance' => 0,
            'pending_balance' => 0,
            'opening_date' => $request->opening_date,
            'status' => 'active',
            'notes' => $request->notes,
        ]);

        $account->load(['member', 'savingsType', 'branch']);

        return response()->json([
            'success' => true,
            'message' => 'Savings account created successfully',
            'data' => $account
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(SavingsAccount $savingsAccount): JsonResponse
    {
        // Check if user can access this account
        if (!auth()->user()->isSuperAdmin() && $savingsAccount->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this account'
            ], 403);
        }

        $savingsAccount->load(['member', 'savingsType', 'branch', 'transactions.processedBy']);

        return response()->json([
            'success' => true,
            'message' => 'Savings account retrieved successfully',
            'data' => $savingsAccount
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SavingsAccount $savingsAccount): JsonResponse
    {
        // Check if user can access this account
        if (!auth()->user()->isSuperAdmin() && $savingsAccount->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this account'
            ], 403);
        }

        $request->validate([
            'status' => 'nullable|in:active,inactive,frozen,closed',
            'notes' => 'nullable|string',
        ]);

        $savingsAccount->update($request->only(['status', 'notes']));
        $savingsAccount->load(['member', 'savingsType', 'branch']);

        return response()->json([
            'success' => true,
            'message' => 'Savings account updated successfully',
            'data' => $savingsAccount
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SavingsAccount $savingsAccount): JsonResponse
    {
        // Check if user can access this account
        if (!auth()->user()->isSuperAdmin() && $savingsAccount->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this account'
            ], 403);
        }

        // Check if account has balance
        if ($savingsAccount->current_balance > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete account with balance'
            ], 422);
        }

        $savingsAccount->delete();

        return response()->json([
            'success' => true,
            'message' => 'Savings account deleted successfully'
        ]);
    }

    /**
     * Get savings account statistics.
     */
    public function statistics(): JsonResponse
    {
        $query = SavingsAccount::query();

        // Filter by branch if user is not super admin
        if (!auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        $stats = [
            'total_accounts' => $query->count(),
            'active_accounts' => $query->where('status', 'active')->count(),
            'inactive_accounts' => $query->where('status', 'inactive')->count(),
            'frozen_accounts' => $query->where('status', 'frozen')->count(),
            'closed_accounts' => $query->where('status', 'closed')->count(),
            'total_balance' => $query->sum('current_balance'),
            'total_available_balance' => $query->sum('available_balance'),
            'new_accounts_this_month' => $query->whereMonth('opening_date', now()->month)
                ->whereYear('opening_date', now()->year)->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Savings account statistics retrieved successfully',
            'data' => $stats
        ]);
    }

    /**
     * Get savings types for dropdown.
     */
    public function savingsTypes(): JsonResponse
    {
        $savingsTypes = SavingsType::active()->get(['id', 'name', 'code', 'interest_rate', 'minimum_balance']);

        return response()->json([
            'success' => true,
            'message' => 'Savings types retrieved successfully',
            'data' => $savingsTypes
        ]);
    }
}
