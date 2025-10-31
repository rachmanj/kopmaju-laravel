<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LoanController extends Controller
{
    /**
     * Display a listing of active loans
     */
    public function index(Request $request)
    {
        $query = Loan::with(['member', 'loanProduct', 'branch', 'installments'])
            ->where('branch_id', auth()->user()->branch_id);

        // Search functionality
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('loan_number', 'like', "%{$searchTerm}%")
                    ->orWhereHas('member', function ($memberQuery) use ($searchTerm) {
                        $memberQuery->where('name', 'like', "%{$searchTerm}%")
                            ->orWhere('member_number', 'like', "%{$searchTerm}%");
                    });
            });
        }

        // Status filter
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $loans = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $loans->items(),
            'pagination' => [
                'current_page' => $loans->currentPage(),
                'last_page' => $loans->lastPage(),
                'per_page' => $loans->perPage(),
                'total' => $loans->total(),
            ],
        ]);
    }

    /**
     * Display the specified loan
     */
    public function show(string $id)
    {
        $loan = Loan::with(['member', 'loanProduct', 'branch', 'installments'])
            ->where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $loan,
        ]);
    }

    /**
     * Process loan payment
     */
    public function processPayment(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'installment_id' => 'required|exists:loan_installments,id',
            'payment_amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,transfer,salary_deduction,savings_deduction',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $loan = Loan::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $installment = LoanInstallment::where('loan_id', $loan->id)
            ->findOrFail($request->installment_id);

        DB::beginTransaction();
        try {
            $paymentAmount = $request->payment_amount;
            $remainingAmount = $installment->outstanding_amount;

            // Check if payment exceeds outstanding amount
            if ($paymentAmount > $remainingAmount) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jumlah pembayaran melebihi sisa angsuran',
                ], 422);
            }

            // Create payment record
            $payment = LoanPayment::create([
                'loan_id' => $loan->id,
                'installment_id' => $installment->id,
                'member_id' => $loan->member_id,
                'branch_id' => $loan->branch_id,
                'payment_amount' => $paymentAmount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'notes' => $request->notes,
                'processed_by' => auth()->id(),
            ]);

            // Update installment
            $newPaidAmount = $installment->paid_amount + $paymentAmount;
            $newOutstandingAmount = $installment->outstanding_amount - $paymentAmount;

            $installment->update([
                'paid_amount' => $newPaidAmount,
                'outstanding_amount' => $newOutstandingAmount,
                'status' => $newOutstandingAmount <= 0 ? 'paid' : 'partial',
                'paid_date' => $newOutstandingAmount <= 0 ? $request->payment_date : null,
            ]);

            // Update loan totals
            $loan->increment('paid_amount', $paymentAmount);
            $loan->decrement('outstanding_amount', $paymentAmount);

            // Check if all installments are paid
            $unpaidInstallments = LoanInstallment::where('loan_id', $loan->id)
                ->where('status', '!=', 'paid')
                ->count();

            if ($unpaidInstallments === 0) {
                $loan->update([
                    'status' => 'completed',
                    'last_payment_date' => $request->payment_date,
                ]);
            } else {
                $loan->update([
                    'last_payment_date' => $request->payment_date,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil diproses',
                'data' => $payment,
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses pembayaran',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get loan payment history
     */
    public function paymentHistory(string $id)
    {
        $loan = Loan::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $payments = LoanPayment::with(['installment', 'processedBy'])
            ->where('loan_id', $loan->id)
            ->orderBy('payment_date', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $payments,
        ]);
    }

    /**
     * Get loan installments
     */
    public function installments(string $id)
    {
        $loan = Loan::where('branch_id', auth()->user()->branch_id)
            ->findOrFail($id);

        $installments = LoanInstallment::where('loan_id', $loan->id)
            ->orderBy('installment_number', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $installments,
        ]);
    }
}
