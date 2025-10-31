<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class JournalEntryController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request)
    {
        $query = JournalEntry::with(['branch', 'creator', 'approver', 'items.chartOfAccount'])
            ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('entry_number', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%")
                    ->orWhere('notes', 'like', "%{$searchTerm}%");
            });
        }

        // Status filter
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('entry_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('entry_date', '<=', $request->date_to);
        }

        // Reference filter
        if ($request->has('reference_type') && $request->reference_type) {
            $query->where('reference_type', $request->reference_type);
        }

        $journalEntries = $query->latest()->paginate(15);
        return response()->json($journalEntries);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'entry_date' => 'required|date',
            'description' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
            'items' => 'required|array|min:2',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.description' => 'required|string|max:500',
            'items.*.debit_amount' => 'required|numeric|min:0',
            'items.*.credit_amount' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate that accounts belong to user's branch
        $accountIds = collect($request->items)->pluck('chart_of_account_id');
        $accounts = ChartOfAccount::whereIn('id', $accountIds)->get();

        if ($accounts->count() !== $accountIds->count()) {
            return response()->json(['message' => 'Some accounts do not exist'], 422);
        }

        // Validate that debit and credit amounts are balanced
        $totalDebit = collect($request->items)->sum('debit_amount');
        $totalCredit = collect($request->items)->sum('credit_amount');

        if ($totalDebit !== $totalCredit) {
            return response()->json(['message' => 'Total debit and credit amounts must be equal'], 422);
        }

        // Validate that each item has either debit or credit, not both
        foreach ($request->items as $item) {
            if ($item['debit_amount'] > 0 && $item['credit_amount'] > 0) {
                return response()->json(['message' => 'Each item must have either debit or credit amount, not both'], 422);
            }
            if ($item['debit_amount'] == 0 && $item['credit_amount'] == 0) {
                return response()->json(['message' => 'Each item must have either debit or credit amount'], 422);
            }
        }

        DB::beginTransaction();
        try {
            $entryNumber = JournalEntry::generateEntryNumber(auth()->user()->branch->code);

            $journalEntry = JournalEntry::create([
                'entry_number' => $entryNumber,
                'branch_id' => auth()->user()->branch_id,
                'created_by' => auth()->id(),
                'entry_date' => $request->entry_date,
                'reference_type' => $request->reference_type,
                'reference_id' => $request->reference_id,
                'description' => $request->description,
                'notes' => $request->notes,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => 'draft',
            ]);

            // Create journal entry items
            foreach ($request->items as $item) {
                JournalEntryItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'chart_of_account_id' => $item['chart_of_account_id'],
                    'description' => $item['description'],
                    'debit_amount' => $item['debit_amount'],
                    'credit_amount' => $item['credit_amount'],
                ]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Journal entry created successfully',
                'journal_entry' => $journalEntry->load(['items.chartOfAccount'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create journal entry', 'error' => $e->getMessage()], 500);
        }
    }

    public function show(JournalEntry $journalEntry)
    {
        // Ensure journal entry belongs to user's branch
        if ($journalEntry->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($journalEntry->load([
            'branch',
            'creator',
            'approver',
            'items.chartOfAccount'
        ]));
    }

    public function update(Request $request, JournalEntry $journalEntry)
    {
        // Ensure journal entry belongs to user's branch
        if ($journalEntry->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow updates for draft entries
        if ($journalEntry->status !== 'draft') {
            return response()->json(['message' => 'Can only update draft journal entries'], 422);
        }

        $validator = Validator::make($request->all(), [
            'entry_date' => 'required|date',
            'description' => 'required|string|max:500',
            'notes' => 'nullable|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
            'items' => 'required|array|min:2',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.description' => 'required|string|max:500',
            'items.*.debit_amount' => 'required|numeric|min:0',
            'items.*.credit_amount' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Validate that accounts belong to user's branch
        $accountIds = collect($request->items)->pluck('chart_of_account_id');
        $accounts = ChartOfAccount::whereIn('id', $accountIds)->get();

        if ($accounts->count() !== $accountIds->count()) {
            return response()->json(['message' => 'Some accounts do not exist'], 422);
        }

        // Validate that debit and credit amounts are balanced
        $totalDebit = collect($request->items)->sum('debit_amount');
        $totalCredit = collect($request->items)->sum('credit_amount');

        if ($totalDebit !== $totalCredit) {
            return response()->json(['message' => 'Total debit and credit amounts must be equal'], 422);
        }

        DB::beginTransaction();
        try {
            $journalEntry->update([
                'entry_date' => $request->entry_date,
                'reference_type' => $request->reference_type,
                'reference_id' => $request->reference_id,
                'description' => $request->description,
                'notes' => $request->notes,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);

            // Delete existing items and create new ones
            $journalEntry->items()->delete();

            foreach ($request->items as $item) {
                JournalEntryItem::create([
                    'journal_entry_id' => $journalEntry->id,
                    'chart_of_account_id' => $item['chart_of_account_id'],
                    'description' => $item['description'],
                    'debit_amount' => $item['debit_amount'],
                    'credit_amount' => $item['credit_amount'],
                ]);
            }

            DB::commit();
            return response()->json([
                'message' => 'Journal entry updated successfully',
                'journal_entry' => $journalEntry->load(['items.chartOfAccount'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update journal entry', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy(JournalEntry $journalEntry)
    {
        // Ensure journal entry belongs to user's branch
        if ($journalEntry->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Only allow deletion of draft entries
        if ($journalEntry->status !== 'draft') {
            return response()->json(['message' => 'Can only delete draft journal entries'], 422);
        }

        DB::beginTransaction();
        try {
            $journalEntry->delete();
            DB::commit();
            return response()->json(['message' => 'Journal entry deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to delete journal entry', 'error' => $e->getMessage()], 500);
        }
    }

    public function post(JournalEntry $journalEntry)
    {
        // Ensure journal entry belongs to user's branch
        if ($journalEntry->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$journalEntry->canBePosted()) {
            return response()->json(['message' => 'Journal entry cannot be posted'], 422);
        }

        DB::beginTransaction();
        try {
            $journalEntry->post();
            DB::commit();
            return response()->json([
                'message' => 'Journal entry posted successfully',
                'journal_entry' => $journalEntry->load(['items.chartOfAccount'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to post journal entry', 'error' => $e->getMessage()], 500);
        }
    }

    public function reverse(JournalEntry $journalEntry)
    {
        // Ensure journal entry belongs to user's branch
        if ($journalEntry->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!$journalEntry->canBeReversed()) {
            return response()->json(['message' => 'Journal entry cannot be reversed'], 422);
        }

        DB::beginTransaction();
        try {
            $journalEntry->reverse();
            DB::commit();
            return response()->json([
                'message' => 'Journal entry reversed successfully',
                'journal_entry' => $journalEntry->load(['items.chartOfAccount'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to reverse journal entry', 'error' => $e->getMessage()], 500);
        }
    }

    public function approve(Request $request, JournalEntry $journalEntry)
    {
        // Ensure journal entry belongs to user's branch
        if ($journalEntry->branch_id !== auth()->user()->branch_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($journalEntry->status !== 'draft') {
            return response()->json(['message' => 'Can only approve draft journal entries'], 422);
        }

        DB::beginTransaction();
        try {
            $journalEntry->approve(auth()->id());
            DB::commit();
            return response()->json([
                'message' => 'Journal entry approved successfully',
                'journal_entry' => $journalEntry->load(['items.chartOfAccount'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to approve journal entry', 'error' => $e->getMessage()], 500);
        }
    }

    public function getStatuses()
    {
        return response()->json([
            'statuses' => JournalEntry::getStatuses(),
        ]);
    }

    public function getTrialBalance(Request $request)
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
                    'account_code' => $account->account_code,
                    'account_name' => $account->account_name,
                    'account_type' => $account->account_type,
                    'debit_amount' => $account->normal_balance === 'debit' ? abs($balance) : 0,
                    'credit_amount' => $account->normal_balance === 'credit' ? abs($balance) : 0,
                ];
            })
            ->filter(function ($account) {
                return $account['debit_amount'] > 0 || $account['credit_amount'] > 0;
            });

        $totalDebit = $accounts->sum('debit_amount');
        $totalCredit = $accounts->sum('credit_amount');

        return response()->json([
            'accounts' => $accounts->values(),
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'is_balanced' => $totalDebit === $totalCredit,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);
    }
}
