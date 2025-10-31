<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ChartOfAccountController extends Controller
{
    public function __construct()
    {
        // Temporarily disable auth middleware for display
        // $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        // REMOVE branch filtering - show all accounts
        $query = ChartOfAccount::with(['parentAccount', 'childAccounts']);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('account_code', 'like', "%{$searchTerm}%")
                    ->orWhere('account_name', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%");
            });
        }

        // Account type filter
        if ($request->has('account_type') && $request->account_type !== 'all') {
            $query->where('account_type', $request->account_type);
        }

        // Account subtype filter
        if ($request->has('account_subtype') && $request->account_subtype !== 'all') {
            $query->where('account_subtype', $request->account_subtype);
        }

        // Active status filter
        if ($request->has('is_active') && $request->is_active !== 'all') {
            $query->where('is_active', $request->is_active === 'true');
        }

        // Parent account filter (for hierarchical view)
        if ($request->has('parent_only')) {
            $query->whereNull('parent_account_id');
        }

        $accounts = $query->orderBy('account_code')->paginate(20);
        return response()->json($accounts);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'account_code' => 'required|string|max:20|unique:chart_of_accounts,account_code',
            'account_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'account_type' => 'required|in:asset,liability,equity,revenue,expense',
            'account_subtype' => 'required|string',
            'normal_balance' => 'required|in:debit,credit',
            'parent_account_id' => 'nullable|exists:chart_of_accounts,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // REMOVE branch validation on parent account - accounts are now shared
        if ($request->parent_account_id) {
            $parentAccount = ChartOfAccount::findOrFail($request->parent_account_id);
            // REMOVED: branch validation
        }

        DB::beginTransaction();
        try {
            $account = ChartOfAccount::create([
                'account_code' => $request->account_code,
                'account_name' => $request->account_name,
                'description' => $request->description,
                'account_type' => $request->account_type,
                'account_subtype' => $request->account_subtype,
                'normal_balance' => $request->normal_balance,
                'parent_account_id' => $request->parent_account_id,
                // REMOVED: 'branch_id' => auth()->user()->branch_id,
                'is_active' => $request->is_active ?? true,
                'is_system_account' => false,
                'notes' => $request->notes,
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Chart of account created successfully',
                'account' => $account->load('parentAccount')  // Remove branch load
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create chart of account', 'error' => $e->getMessage()], 500);
        }
    }

    public function show(ChartOfAccount $chartOfAccount)
    {
        // Ensure account belongs to user's branch
        if ($chartOfAccount->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($chartOfAccount->load([
            'branch',
            'parentAccount',
            'childAccounts',
            'journalEntryItems.journalEntry'
        ]));
    }

    public function update(Request $request, ChartOfAccount $chartOfAccount)
    {
        // Ensure account belongs to user's branch
        if ($chartOfAccount->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Prevent editing system accounts
        if ($chartOfAccount->is_system_account) {
            return response()->json(['message' => 'Cannot edit system accounts'], 422);
        }

        $validator = Validator::make($request->all(), [
            'account_code' => 'required|string|max:20|unique:chart_of_accounts,account_code,' . $chartOfAccount->id,
            'account_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'account_type' => 'required|in:asset,liability,equity,revenue,expense',
            'account_subtype' => 'required|string',
            'normal_balance' => 'required|in:debit,credit',
            'parent_account_id' => 'nullable|exists:chart_of_accounts,id',
            'is_active' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate parent account belongs to same branch
        if ($request->parent_account_id) {
            $parentAccount = ChartOfAccount::findOrFail($request->parent_account_id);
            if ($parentAccount->branch_id !== auth()->user()->branch_id) {
                return response()->json(['message' => 'Parent account must belong to the same branch'], 422);
            }
        }

        DB::beginTransaction();
        try {
            $chartOfAccount->update($request->all());
            DB::commit();
            return response()->json([
                'message' => 'Chart of account updated successfully',
                'account' => $chartOfAccount->load(['branch', 'parentAccount'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update chart of account', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(ChartOfAccount $chartOfAccount)
    {
        // Ensure account belongs to user's branch
        if ($chartOfAccount->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Prevent deleting system accounts
        if ($chartOfAccount->is_system_account) {
            return response()->json(['message' => 'Cannot delete system accounts'], 422);
        }

        // Check if account has child accounts
        if ($chartOfAccount->childAccounts()->count() > 0) {
            return response()->json(['message' => 'Cannot delete account with child accounts'], 422);
        }

        // Check if account has journal entries
        if ($chartOfAccount->journalEntryItems()->count() > 0) {
            return response()->json(['message' => 'Cannot delete account with journal entries'], 422);
        }

        DB::beginTransaction();
        try {
            $chartOfAccount->delete();
            DB::commit();
            return response()->json(['message' => 'Chart of account deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to delete chart of account', 'error' => $e->getMessage()], 500);
        }
    }

    public function getAccountTypes()
    {
        return response()->json([
            'account_types' => ChartOfAccount::getAccountTypes(),
            'account_subtypes' => ChartOfAccount::getAccountSubtypes(),
            'normal_balances' => ChartOfAccount::getNormalBalances(),
        ]);
    }

    public function getHierarchy()
    {
        $accounts = ChartOfAccount::with(['childAccounts'])
            ->where('branch_id', auth()->user()->branch_id)
            ->whereNull('parent_account_id')
            ->orderBy('account_code')
            ->get();

        return response()->json($accounts);
    }

    public function getBalances(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth());
        $dateTo = $request->get('date_to', now()->endOfMonth());

        $accounts = ChartOfAccount::where('branch_id', auth()->user()->branch_id)
            ->where('is_active', true)
            ->orderBy('account_code')
            ->get()
            ->map(function ($account) use ($dateFrom, $dateTo) {
                $debitTotal = $account->journalEntryItems()
                    ->whereHas('journalEntry', function ($query) use ($dateFrom, $dateTo) {
                        $query->where('status', 'posted')
                            ->whereBetween('entry_date', [$dateFrom, $dateTo]);
                    })
                    ->sum('debit_amount');

                $creditTotal = $account->journalEntryItems()
                    ->whereHas('journalEntry', function ($query) use ($dateFrom, $dateTo) {
                        $query->where('status', 'posted')
                            ->whereBetween('entry_date', [$dateFrom, $dateTo]);
                    })
                    ->sum('credit_amount');

                $balance = $account->normal_balance === 'debit'
                    ? $debitTotal - $creditTotal
                    : $creditTotal - $debitTotal;

                return [
                    'id' => $account->id,
                    'account_code' => $account->account_code,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'normal_balance' => $account->normal_balance,
                    'debit_total' => $debitTotal,
                    'credit_total' => $creditTotal,
                    'balance' => $balance,
                ];
            });

        return response()->json($accounts);
    }
}
