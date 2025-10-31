<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SavingsTransaction;
use App\Models\SavingsAccount;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SavingsTransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = SavingsTransaction::with(['savingsAccount.member', 'savingsAccount.savingsType', 'branch', 'processedBy']);

        // Filter by branch if user is not super admin
        if (!auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhereHas('savingsAccount.member', function ($memberQuery) use ($search) {
                        $memberQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('member_number', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by transaction type
        if ($request->has('transaction_type')) {
            $query->where('transaction_type', $request->get('transaction_type'));
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->where('transaction_date', '>=', $request->get('date_from'));
        }
        if ($request->has('date_to')) {
            $query->where('transaction_date', '<=', $request->get('date_to'));
        }

        // Filter by savings account
        if ($request->has('savings_account_id')) {
            $query->where('savings_account_id', $request->get('savings_account_id'));
        }

        $transactions = $query->orderBy('transaction_date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Savings transactions retrieved successfully',
            'data' => $transactions->items(),
            'pagination' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
                'from' => $transactions->firstItem(),
                'to' => $transactions->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'savings_account_id' => 'required|exists:savings_accounts,id',
            'transaction_type' => 'required|in:deposit,withdrawal,interest_credit,penalty,transfer_in,transfer_out,adjustment',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string',
            'notes' => 'nullable|string',
            'payment_method' => 'nullable|in:cash,transfer,salary_deduction,other',
            'reference_number' => 'nullable|string',
            'transaction_date' => 'required|date',
        ]);

        $savingsAccount = SavingsAccount::with(['member', 'savingsType'])->findOrFail($request->savings_account_id);

        // Check if user can access this account
        if (!auth()->user()->isSuperAdmin() && $savingsAccount->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this account'
            ], 403);
        }

        // Validate transaction based on type
        if ($request->transaction_type === 'withdrawal') {
            if (!$savingsAccount->canWithdraw($request->amount)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Withdrawal amount exceeds available balance or violates account rules'
                ], 422);
            }
        } elseif ($request->transaction_type === 'deposit') {
            if (!$savingsAccount->canDeposit($request->amount)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Deposit amount violates account rules'
                ], 422);
            }
        }

        DB::beginTransaction();
        try {
            $transactionNumber = SavingsTransaction::generateTransactionNumber(
                $savingsAccount->branch->code,
                $request->transaction_type
            );

            $balanceBefore = $savingsAccount->current_balance;
            $amount = $request->amount;

            // Calculate new balance based on transaction type
            if (in_array($request->transaction_type, ['deposit', 'interest_credit', 'transfer_in'])) {
                $balanceAfter = $balanceBefore + $amount;
            } else {
                $balanceAfter = $balanceBefore - $amount;
            }

            // Create transaction
            $transaction = SavingsTransaction::create([
                'transaction_number' => $transactionNumber,
                'savings_account_id' => $savingsAccount->id,
                'member_id' => $savingsAccount->member_id,
                'branch_id' => $savingsAccount->branch_id,
                'processed_by' => auth()->id(),
                'transaction_type' => $request->transaction_type,
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'description' => $request->description,
                'notes' => $request->notes,
                'status' => 'completed',
                'payment_method' => $request->payment_method ?? 'cash',
                'reference_number' => $request->reference_number,
                'transaction_date' => $request->transaction_date,
                'processed_at' => now(),
            ]);

            // Update account balance
            $savingsAccount->update([
                'current_balance' => $balanceAfter,
                'available_balance' => $balanceAfter,
                'last_transaction_date' => $request->transaction_date,
            ]);

            DB::commit();

            $transaction->load(['savingsAccount.member', 'savingsAccount.savingsType', 'branch', 'processedBy']);

            return response()->json([
                'success' => true,
                'message' => 'Transaction created successfully',
                'data' => $transaction
            ], 201);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create transaction: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SavingsTransaction $savingsTransaction): JsonResponse
    {
        // Check if user can access this transaction
        if (!auth()->user()->isSuperAdmin() && $savingsTransaction->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this transaction'
            ], 403);
        }

        $savingsTransaction->load(['savingsAccount.member', 'savingsAccount.savingsType', 'branch', 'processedBy']);

        return response()->json([
            'success' => true,
            'message' => 'Transaction retrieved successfully',
            'data' => $savingsTransaction
        ]);
    }

    /**
     * Get transaction statistics.
     */
    public function statistics(): JsonResponse
    {
        $query = SavingsTransaction::query();

        // Filter by branch if user is not super admin
        if (!auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        $stats = [
            'total_transactions' => $query->count(),
            'total_deposits' => $query->where('transaction_type', 'deposit')->sum('amount'),
            'total_withdrawals' => $query->where('transaction_type', 'withdrawal')->sum('amount'),
            'total_interest_credits' => $query->where('transaction_type', 'interest_credit')->sum('amount'),
            'transactions_today' => $query->whereDate('transaction_date', today())->count(),
            'transactions_this_month' => $query->whereMonth('transaction_date', now()->month)
                ->whereYear('transaction_date', now()->year)->count(),
            'pending_transactions' => $query->where('status', 'pending')->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Transaction statistics retrieved successfully',
            'data' => $stats
        ]);
    }

    /**
     * Get transaction types for dropdown.
     */
    public function transactionTypes(): JsonResponse
    {
        $types = [
            ['value' => 'deposit', 'label' => 'Setoran'],
            ['value' => 'withdrawal', 'label' => 'Penarikan'],
            ['value' => 'interest_credit', 'label' => 'Bunga'],
            ['value' => 'penalty', 'label' => 'Denda'],
            ['value' => 'transfer_in', 'label' => 'Transfer Masuk'],
            ['value' => 'transfer_out', 'label' => 'Transfer Keluar'],
            ['value' => 'adjustment', 'label' => 'Penyesuaian'],
        ];

        return response()->json([
            'success' => true,
            'message' => 'Transaction types retrieved successfully',
            'data' => $types
        ]);
    }
}
