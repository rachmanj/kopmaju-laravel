<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Services\LoanService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class LoanApplicationController extends Controller
{
    protected $loanService;

    public function __construct(LoanService $loanService)
    {
        $this->loanService = $loanService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = LoanApplication::with(['member', 'loanProduct', 'branch', 'approvedBy', 'disbursedBy']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by branch (for non-super-admin users)
        if (auth()->user()->branch_id && !auth()->user()->hasRole('super-admin')) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('application_number', 'like', "%{$search}%")
                    ->orWhereHas('member', function ($memberQuery) use ($search) {
                        $memberQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('member_number', 'like', "%{$search}%");
                    });
            });
        }

        $applications = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'data' => $applications->items(),
            'meta' => [
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
                'per_page' => $applications->perPage(),
                'total' => $applications->total(),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'loan_product_id' => 'required|exists:loan_products,id',
            'amount' => 'required|numeric|min:0',
            'term_months' => 'required|integer|min:1',
            'purpose' => 'required|string|max:1000',
            'guarantor_name' => 'required|string|max:255',
            'guarantor_phone' => 'required|string|max:20',
            'guarantor_address' => 'required|string|max:500',
            'monthly_income' => 'nullable|numeric|min:0',
            'other_loans' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Get member and loan product for validation
        $member = \App\Models\Member::findOrFail($validated['member_id']);
        $loanProduct = \App\Models\LoanProduct::findOrFail($validated['loan_product_id']);

        // Validate amount against loan product limits
        if ($validated['amount'] < $loanProduct->min_amount || $validated['amount'] > $loanProduct->max_amount) {
            return response()->json([
                'message' => 'Jumlah pinjaman tidak sesuai dengan batas produk pinjaman',
                'errors' => [
                    'amount' => ['Jumlah harus antara ' . number_format($loanProduct->min_amount, 0, ',', '.') . ' - ' . number_format($loanProduct->max_amount, 0, ',', '.')]
                ]
            ], 422);
        }

        // Validate term against loan product limits
        if ($validated['term_months'] < $loanProduct->min_term_months || $validated['term_months'] > $loanProduct->max_term_months) {
            return response()->json([
                'message' => 'Tenor tidak sesuai dengan batas produk pinjaman',
                'errors' => [
                    'term_months' => ['Tenor harus antara ' . $loanProduct->min_term_months . ' - ' . $loanProduct->max_term_months . ' bulan']
                ]
            ], 422);
        }

        $application = LoanApplication::create([
            'member_id' => $validated['member_id'],
            'loan_product_id' => $validated['loan_product_id'],
            'branch_id' => $member->branch_id,
            'requested_amount' => $validated['amount'],
            'requested_term_months' => $validated['term_months'],
            'installment_frequency' => $loanProduct->installment_frequency,
            'status' => 'pending',
            'purpose' => $validated['purpose'],
            'notes' => $validated['notes'],
        ]);

        $application->load(['member', 'loanProduct', 'branch']);

        return response()->json([
            'message' => 'Aplikasi pinjaman berhasil diajukan',
            'data' => $application,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(LoanApplication $loanApplication): JsonResponse
    {
        $loanApplication->load(['member', 'loanProduct', 'branch', 'approvedBy', 'disbursedBy', 'loan']);

        return response()->json([
            'data' => $loanApplication,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, LoanApplication $loanApplication): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected', 'disbursed'])],
            'rejection_reason' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        $loanApplication->update($validated);

        return response()->json([
            'message' => 'Aplikasi pinjaman berhasil diperbarui',
            'data' => $loanApplication,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LoanApplication $loanApplication): JsonResponse
    {
        if ($loanApplication->status !== 'pending') {
            return response()->json([
                'message' => 'Tidak dapat menghapus aplikasi yang sudah diproses',
            ], 422);
        }

        $loanApplication->delete();

        return response()->json([
            'message' => 'Aplikasi pinjaman berhasil dihapus',
        ]);
    }

    /**
     * Approve a loan application
     */
    public function approve(Request $request, LoanApplication $loanApplication): JsonResponse
    {
        if ($loanApplication->status !== 'pending') {
            return response()->json([
                'message' => 'Aplikasi sudah diproses sebelumnya',
            ], 422);
        }

        $validated = $request->validate([
            'approved_amount' => 'nullable|numeric|min:0',
            'approved_term_months' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $approvedAmount = (float) ($validated['approved_amount'] ?? $loanApplication->requested_amount);
            $approvedTerm = (int) ($validated['approved_term_months'] ?? $loanApplication->requested_term_months);

            $loanApplication->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'notes' => $validated['notes'] ?? $loanApplication->notes,
            ]);

            // Calculate loan details with approved amounts
            $loanDetails = $this->calculateLoanDetailsForApproval(
                $loanApplication->loanProduct,
                $approvedAmount,
                $approvedTerm,
                $loanApplication->installment_frequency
            );

            // Create loan record
            $loan = Loan::create([
                'loan_number' => $this->generateLoanNumber($loanApplication),
                'loan_application_id' => $loanApplication->id,
                'member_id' => $loanApplication->member_id,
                'loan_product_id' => $loanApplication->loan_product_id,
                'branch_id' => $loanApplication->branch_id,
                'principal_amount' => $approvedAmount,
                'term_months' => $approvedTerm,
                'interest_rate' => $loanApplication->loanProduct->interest_rate,
                'interest_type' => $loanApplication->loanProduct->interest_type,
                'installment_frequency' => $loanApplication->installment_frequency,
                'installment_amount' => $loanDetails['installment_amount'],
                'total_amount' => $loanDetails['total_amount'],
                'total_installments' => $approvedTerm,
                'paid_amount' => 0,
                'outstanding_amount' => $loanDetails['total_amount'],
                'paid_installments' => 0,
                'status' => 'active',
                'disbursement_date' => $loanDetails['disbursement_date'],
                'maturity_date' => $loanDetails['maturity_date'],
                'notes' => $validated['notes'] ?? $loanApplication->notes,
            ]);

            // Generate installments
            $this->loanService->generateInstallments($loan);

            DB::commit();

            $loanApplication->load(['member', 'loanProduct', 'branch', 'approvedBy', 'loan']);

            return response()->json([
                'message' => 'Aplikasi pinjaman berhasil disetujui',
                'data' => $loanApplication,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi kesalahan saat menyetujui aplikasi',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reject a loan application
     */
    public function reject(Request $request, LoanApplication $loanApplication): JsonResponse
    {
        if ($loanApplication->status !== 'pending') {
            return response()->json([
                'message' => 'Aplikasi sudah diproses sebelumnya',
            ], 422);
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $loanApplication->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $loanApplication->load(['member', 'loanProduct', 'branch', 'approvedBy']);

        return response()->json([
            'message' => 'Aplikasi pinjaman berhasil ditolak',
            'data' => $loanApplication,
        ]);
    }

    /**
     * Disburse a loan
     */
    public function disburse(Request $request, LoanApplication $loanApplication): JsonResponse
    {
        if ($loanApplication->status !== 'approved') {
            return response()->json([
                'message' => 'Aplikasi harus disetujui terlebih dahulu',
            ], 422);
        }

        if (!$loanApplication->loan) {
            return response()->json([
                'message' => 'Data pinjaman tidak ditemukan',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $loanApplication->update([
                'status' => 'disbursed',
                'disbursed_by' => auth()->id(),
                'disbursed_at' => now(),
            ]);

            $loanApplication->loan->update([
                'status' => 'active',
                'disbursed_at' => now(),
            ]);

            DB::commit();

            $loanApplication->load(['member', 'loanProduct', 'branch', 'approvedBy', 'disbursedBy', 'loan']);

            return response()->json([
                'message' => 'Pinjaman berhasil dicairkan',
                'data' => $loanApplication,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Terjadi kesalahan saat mencairkan pinjaman',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Calculate loan details for approval
     */
    private function calculateLoanDetailsForApproval($loanProduct, $principal, $termMonths, $installmentFrequency): array
    {
        $interestRate = $loanProduct->interest_rate;
        $interestType = $loanProduct->interest_type;

        // Calculate total interest
        if ($interestType === 'flat_rate') {
            $totalInterest = $this->calculateFlatRateInterest($principal, $interestRate, $termMonths);
        } else {
            $totalInterest = $this->calculateDecliningBalanceInterest($principal, $interestRate, $termMonths);
        }

        // Calculate installment amount
        $installmentAmount = ($principal + $totalInterest) / $termMonths;
        $totalAmount = $principal + $totalInterest;

        // Calculate dates
        $disbursementDate = now()->toDateString();
        $maturityDate = \Carbon\Carbon::parse($disbursementDate)->addMonths($termMonths)->toDateString();

        return [
            'principal_amount' => $principal,
            'interest_rate' => $interestRate,
            'interest_type' => $interestType,
            'term_months' => $termMonths,
            'total_interest' => $totalInterest,
            'total_amount' => $totalAmount,
            'installment_amount' => $installmentAmount,
            'disbursement_date' => $disbursementDate,
            'maturity_date' => $maturityDate,
            'total_installments' => $termMonths,
        ];
    }

    /**
     * Calculate flat rate interest
     */
    private function calculateFlatRateInterest(float $principal, float $rate, int $termMonths): float
    {
        $monthlyRate = $rate / 12 / 100;
        return $principal * $monthlyRate * $termMonths;
    }

    /**
     * Calculate declining balance interest
     */
    private function calculateDecliningBalanceInterest(float $principal, float $rate, int $termMonths): float
    {
        $monthlyRate = $rate / 12 / 100;
        $monthlyPayment = $principal * ($monthlyRate * pow(1 + $monthlyRate, $termMonths)) / (pow(1 + $monthlyRate, $termMonths) - 1);
        return ($monthlyPayment * $termMonths) - $principal;
    }

    /**
     * Generate loan number
     */
    private function generateLoanNumber(LoanApplication $application): string
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $branchCode = $application->branch?->code ?? 'HO';

        $lastLoan = Loan::where('loan_number', 'like', "{$branchCode}LOAN{$year}{$month}%")
            ->orderBy('loan_number', 'desc')
            ->first();

        if ($lastLoan) {
            $lastSequence = (int) substr($lastLoan->loan_number, -4);
            $sequence = str_pad($lastSequence + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $sequence = '0001';
        }

        return "{$branchCode}LOAN{$year}{$month}{$sequence}";
    }
}
