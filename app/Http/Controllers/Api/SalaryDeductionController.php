<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SalaryDeductionPayment;
use App\Models\Member;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class SalaryDeductionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of salary deduction payments.
     */
    public function index(Request $request)
    {
        $query = SalaryDeductionPayment::with(['member', 'sale', 'creator'])
            ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('payment_number', 'like', "%{$searchTerm}%")
                    ->orWhereHas('member', function ($memberQuery) use ($searchTerm) {
                        $memberQuery->where('name', 'like', "%{$searchTerm}%")
                            ->orWhere('member_number', 'like', "%{$searchTerm}%");
                    });
            });
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('deduction_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('deduction_date', '<=', $request->date_to);
        }

        // Filter by status
        if ($request->has('status') && $request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by member
        if ($request->has('member_id') && $request->member_id) {
            $query->where('member_id', $request->member_id);
        }

        $payments = $query->latest('created_at')->paginate(15);

        return response()->json($payments);
    }

    /**
     * Store a newly created salary deduction payment.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'sale_id' => 'required|exists:sales,id',
            'member_id' => 'required|exists:members,id',
            'amount' => 'required|numeric|min:0',
            'deduction_date' => 'required|date|after:today',
            'payroll_period_start' => 'required|date',
            'payroll_period_end' => 'required|date|after:payroll_period_start',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $member = Member::findOrFail($request->member_id);

            // Check if member has employment information
            if (!$member->company_name || !$member->monthly_income) {
                throw new \Exception('Member employment information is required for salary deduction payments');
            }

            // Check if member belongs to the same branch
            if ($member->branch_id !== auth()->user()->branch_id) {
                throw new \Exception('Member does not belong to your branch');
            }

            $payment = SalaryDeductionPayment::create([
                'payment_number' => SalaryDeductionPayment::generatePaymentNumber(auth()->user()->branch->code),
                'sale_id' => $request->sale_id,
                'member_id' => $request->member_id,
                'branch_id' => auth()->user()->branch_id,
                'amount' => $request->amount,
                'deduction_date' => $request->deduction_date,
                'payroll_period_start' => $request->payroll_period_start,
                'payroll_period_end' => $request->payroll_period_end,
                'status' => 'pending',
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Salary deduction payment created successfully',
                'payment' => $payment->load(['member', 'sale', 'creator'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create salary deduction payment',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified salary deduction payment.
     */
    public function show(SalaryDeductionPayment $salaryDeductionPayment)
    {
        $this->authorize('view', $salaryDeductionPayment);

        return response()->json($salaryDeductionPayment->load(['member', 'sale', 'creator']));
    }

    /**
     * Update the specified salary deduction payment.
     */
    public function update(Request $request, SalaryDeductionPayment $salaryDeductionPayment)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0',
            'deduction_date' => 'required|date',
            'payroll_period_start' => 'required|date',
            'payroll_period_end' => 'required|date|after:payroll_period_start',
            'status' => 'required|in:pending,processed,failed,cancelled',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $salaryDeductionPayment->update([
                'amount' => $request->amount,
                'deduction_date' => $request->deduction_date,
                'payroll_period_start' => $request->payroll_period_start,
                'payroll_period_end' => $request->payroll_period_end,
                'status' => $request->status,
                'notes' => $request->notes,
            ]);

            DB::commit();
            return response()->json([
                'message' => 'Salary deduction payment updated successfully',
                'payment' => $salaryDeductionPayment->load(['member', 'sale', 'creator'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to update salary deduction payment',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified salary deduction payment.
     */
    public function destroy(SalaryDeductionPayment $salaryDeductionPayment)
    {
        $this->authorize('delete', $salaryDeductionPayment);

        if ($salaryDeductionPayment->status === 'processed') {
            return response()->json([
                'message' => 'Cannot delete processed salary deduction payment'
            ], 422);
        }

        $salaryDeductionPayment->delete();

        return response()->json([
            'message' => 'Salary deduction payment deleted successfully'
        ], 200);
    }

    /**
     * Get salary deduction statistics.
     */
    public function statistics(Request $request)
    {
        $branchId = auth()->user()->branch_id;
        $dateFrom = $request->get('date_from', Carbon::now()->startOfMonth());
        $dateTo = $request->get('date_to', Carbon::now()->endOfMonth());

        $totalPending = SalaryDeductionPayment::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'pending')
            ->sum('amount');

        $totalProcessed = SalaryDeductionPayment::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'processed')
            ->sum('amount');

        $totalFailed = SalaryDeductionPayment::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'failed')
            ->sum('amount');

        $totalCount = SalaryDeductionPayment::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->count();

        $pendingCount = SalaryDeductionPayment::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'pending')
            ->count();

        $processedCount = SalaryDeductionPayment::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'processed')
            ->count();

        $failedCount = SalaryDeductionPayment::where('branch_id', $branchId)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'failed')
            ->count();

        return response()->json([
            'total_amount' => round($totalPending + $totalProcessed + $totalFailed, 2),
            'total_pending_amount' => round($totalPending, 2),
            'total_processed_amount' => round($totalProcessed, 2),
            'total_failed_amount' => round($totalFailed, 2),
            'total_count' => $totalCount,
            'pending_count' => $pendingCount,
            'processed_count' => $processedCount,
            'failed_count' => $failedCount,
        ]);
    }

    /**
     * Get pending salary deduction payments for a member.
     */
    public function getMemberPendingPayments(Request $request, Member $member)
    {
        $payments = SalaryDeductionPayment::getPendingPayments($member->id);
        $totalAmount = SalaryDeductionPayment::getTotalPendingAmount($member->id);

        return response()->json([
            'payments' => $payments,
            'total_amount' => $totalAmount,
            'member' => $member,
        ]);
    }

    /**
     * Process salary deduction payments (mark as processed).
     */
    public function processPayments(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_ids' => 'required|array|min:1',
            'payment_ids.*' => 'exists:salary_deduction_payments,id',
            'processed_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $payments = SalaryDeductionPayment::whereIn('id', $request->payment_ids)
                ->where('branch_id', auth()->user()->branch_id)
                ->where('status', 'pending')
                ->get();

            if ($payments->isEmpty()) {
                throw new \Exception('No pending payments found to process');
            }

            $processedCount = 0;
            foreach ($payments as $payment) {
                $payment->update([
                    'status' => 'processed',
                    'notes' => $payment->notes . "\nProcessed on: " . $request->processed_date . ". " . ($request->notes ?? ''),
                ]);
                $processedCount++;
            }

            DB::commit();
            return response()->json([
                'message' => "Successfully processed {$processedCount} salary deduction payments",
                'processed_count' => $processedCount,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to process salary deduction payments',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel salary deduction payments.
     */
    public function cancelPayments(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_ids' => 'required|array|min:1',
            'payment_ids.*' => 'exists:salary_deduction_payments,id',
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            $payments = SalaryDeductionPayment::whereIn('id', $request->payment_ids)
                ->where('branch_id', auth()->user()->branch_id)
                ->whereIn('status', ['pending', 'failed'])
                ->get();

            if ($payments->isEmpty()) {
                throw new \Exception('No cancellable payments found');
            }

            $cancelledCount = 0;
            foreach ($payments as $payment) {
                $payment->update([
                    'status' => 'cancelled',
                    'notes' => $payment->notes . "\nCancelled: " . $request->reason,
                ]);
                $cancelledCount++;
            }

            DB::commit();
            return response()->json([
                'message' => "Successfully cancelled {$cancelledCount} salary deduction payments",
                'cancelled_count' => $cancelledCount,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to cancel salary deduction payments',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
