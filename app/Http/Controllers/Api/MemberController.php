<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Branch;
use App\Models\SalaryDeductionPayment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Member::with('branch');

        // Filter by branch if user is not super admin
        if (!auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('member_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Filter by branch
        if ($request->has('branch_id') && auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', $request->get('branch_id'));
        }

        $members = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'message' => 'Members retrieved successfully',
            'data' => $members->items(),
            'pagination' => [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'per_page' => $members->perPage(),
                'total' => $members->total(),
                'from' => $members->firstItem(),
                'to' => $members->lastItem(),
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:members,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'id_card_number' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'occupation' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'monthly_income' => 'nullable|numeric|min:0',
            'branch_id' => [
                'required',
                'exists:branches,id',
                Rule::in(
                    auth()->user()->isSuperAdmin()
                        ? Branch::pluck('id')->toArray()
                        : [auth()->user()->branch_id]
                )
            ],
            'join_date' => 'required|date',
            'status' => 'nullable|in:active,inactive,suspended',
            'notes' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'emergency_contact_relationship' => 'nullable|string|max:100',
        ]);

        $branch = Branch::findOrFail($request->branch_id);
        $memberNumber = Member::generateMemberNumber($branch->code);

        $member = Member::create([
            'member_number' => $memberNumber,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'id_card_number' => $request->id_card_number,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'occupation' => $request->occupation,
            'company_name' => $request->company_name,
            'monthly_income' => $request->monthly_income,
            'branch_id' => $request->branch_id,
            'join_date' => $request->join_date,
            'status' => $request->status ?? 'active',
            'notes' => $request->notes,
            'emergency_contact_name' => $request->emergency_contact_name,
            'emergency_contact_phone' => $request->emergency_contact_phone,
            'emergency_contact_relationship' => $request->emergency_contact_relationship,
        ]);

        $member->load('branch');

        return response()->json([
            'success' => true,
            'message' => 'Member created successfully',
            'data' => $member
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Member $member): JsonResponse
    {
        // Check if user can access this member
        if (!auth()->user()->isSuperAdmin() && $member->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this member'
            ], 403);
        }

        $member->load('branch');

        return response()->json([
            'success' => true,
            'message' => 'Member retrieved successfully',
            'data' => $member
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Member $member): JsonResponse
    {
        // Check if user can access this member
        if (!auth()->user()->isSuperAdmin() && $member->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this member'
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:members,email,' . $member->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'id_card_number' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'occupation' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'monthly_income' => 'nullable|numeric|min:0',
            'branch_id' => [
                'required',
                'exists:branches,id',
                Rule::in(
                    auth()->user()->isSuperAdmin()
                        ? Branch::pluck('id')->toArray()
                        : [auth()->user()->branch_id]
                )
            ],
            'join_date' => 'required|date',
            'status' => 'nullable|in:active,inactive,suspended',
            'notes' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'emergency_contact_relationship' => 'nullable|string|max:100',
        ]);

        $member->update($request->all());
        $member->load('branch');

        return response()->json([
            'success' => true,
            'message' => 'Member updated successfully',
            'data' => $member
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member): JsonResponse
    {
        // Check if user can access this member
        if (!auth()->user()->isSuperAdmin() && $member->branch_id !== auth()->user()->branch_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this member'
            ], 403);
        }

        // Check if member has active savings or loans
        if (
            $member->savingsAccounts()->where('status', 'active')->exists() ||
            $member->loans()->whereIn('status', ['pending', 'approved', 'active'])->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete member with active savings or loans'
            ], 422);
        }

        $member->delete();

        return response()->json([
            'success' => true,
            'message' => 'Member deleted successfully'
        ]);
    }

    /**
     * Get member statistics.
     */
    public function statistics(): JsonResponse
    {
        $query = Member::query();

        // Filter by branch if user is not super admin
        if (!auth()->user()->isSuperAdmin()) {
            $query->where('branch_id', auth()->user()->branch_id);
        }

        $stats = [
            'total_members' => $query->count(),
            'active_members' => $query->where('status', 'active')->count(),
            'inactive_members' => $query->where('status', 'inactive')->count(),
            'suspended_members' => $query->where('status', 'suspended')->count(),
            'new_members_this_month' => $query->whereMonth('join_date', now()->month)
                ->whereYear('join_date', now()->year)->count(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Member statistics retrieved successfully',
            'data' => $stats
        ]);
    }

    /**
     * Get salary deduction information for a member
     */
    public function getSalaryDeductionInfo(int $memberId): JsonResponse
    {
        try {
            $member = Member::findOrFail($memberId);

            // Check if member has employment information
            if (!$member->company_name || !$member->monthly_income) {
                return response()->json([
                    'success' => false,
                    'message' => 'Member employment information is incomplete',
                    'is_eligible' => false,
                ], 400);
            }

            $pendingPayments = SalaryDeductionPayment::getPendingPayments($memberId);
            $totalPendingAmount = SalaryDeductionPayment::getTotalPendingAmount($memberId);

            return response()->json([
                'success' => true,
                'member' => $member,
                'pending_payments' => $pendingPayments,
                'total_pending_amount' => $totalPendingAmount,
                'monthly_income' => $member->monthly_income,
                'is_eligible' => true,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get salary deduction info',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate salary deduction eligibility for a member
     */
    public function validateSalaryDeduction(Request $request, int $memberId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
            ]);

            $member = Member::findOrFail($memberId);
            $amount = $validated['amount'];

            // Check if member has employment information
            if (!$member->company_name || !$member->monthly_income) {
                return response()->json([
                    'is_eligible' => false,
                    'reason' => 'Informasi pekerjaan anggota tidak lengkap',
                    'max_allowed_amount' => 0,
                ]);
            }

            // Get current pending amount
            $totalPendingAmount = SalaryDeductionPayment::getTotalPendingAmount($memberId);
            $totalAfterDeduction = $totalPendingAmount + $amount;

            // Calculate maximum allowed amount (70% of monthly income)
            $maxAllowedAmount = $member->monthly_income * 0.7;
            $maxNewDeduction = max(0, $maxAllowedAmount - $totalPendingAmount);

            // Check if total pending + new deduction exceeds 70% of monthly income
            if ($totalAfterDeduction > $maxAllowedAmount) {
                return response()->json([
                    'is_eligible' => false,
                    'reason' => "Total potong gaji tidak boleh melebihi 70% dari gaji bulanan ({$this->formatCurrency($maxAllowedAmount)})",
                    'max_allowed_amount' => $maxNewDeduction,
                ]);
            }

            // Check if amount is too small
            if ($amount < 10000) {
                return response()->json([
                    'is_eligible' => false,
                    'reason' => 'Jumlah potong gaji minimum adalah Rp 10.000',
                    'max_allowed_amount' => $maxNewDeduction,
                ]);
            }

            return response()->json([
                'is_eligible' => true,
                'max_allowed_amount' => $maxNewDeduction,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'is_eligible' => false,
                'reason' => 'Terjadi kesalahan dalam validasi',
                'max_allowed_amount' => 0,
            ], 500);
        }
    }

    /**
     * Get credit information for a member
     */
    public function getCreditInfo(int $memberId): JsonResponse
    {
        try {
            $member = Member::findOrFail($memberId);

            // Check if member has credit limit
            if (!$member->credit_limit || $member->credit_limit <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Member does not have credit limit set',
                    'is_eligible' => false,
                ], 400);
            }

            // Get credit sales
            $creditSales = \App\Models\Sale::where('member_id', $memberId)
                ->where('payment_method', 'credit')
                ->where('credit_status', 'approved')
                ->where('status', 'completed')
                ->get();

            $totalOutstandingCredit = $creditSales->sum('total_amount');
            $availableCredit = $member->credit_limit - $totalOutstandingCredit;

            return response()->json([
                'success' => true,
                'member' => $member,
                'credit_sales' => $creditSales,
                'total_outstanding_credit' => $totalOutstandingCredit,
                'available_credit' => $availableCredit,
                'is_eligible' => true,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get credit info',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate credit eligibility for a member
     */
    public function validateCredit(Request $request, int $memberId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'amount' => 'required|numeric|min:0.01',
            ]);

            $member = Member::findOrFail($memberId);
            $amount = $validated['amount'];

            // Check if member has credit limit
            if (!$member->credit_limit || $member->credit_limit <= 0) {
                return response()->json([
                    'is_eligible' => false,
                    'reason' => 'Anggota tidak memiliki limit kredit',
                    'max_allowed_amount' => 0,
                ]);
            }

            // Get current outstanding credit
            $totalOutstandingCredit = \App\Models\Sale::where('member_id', $memberId)
                ->where('payment_method', 'credit')
                ->where('credit_status', 'approved')
                ->where('status', 'completed')
                ->sum('total_amount');

            $availableCredit = $member->credit_limit - $totalOutstandingCredit;

            // Check if amount exceeds available credit
            if ($amount > $availableCredit) {
                return response()->json([
                    'is_eligible' => false,
                    'reason' => "Jumlah kredit melebihi kredit tersedia ({$this->formatCurrency($availableCredit)})",
                    'max_allowed_amount' => $availableCredit,
                ]);
            }

            // Check if amount is too small
            if ($amount < 10000) {
                return response()->json([
                    'is_eligible' => false,
                    'reason' => 'Jumlah kredit minimum adalah Rp 10.000',
                    'max_allowed_amount' => $availableCredit,
                ]);
            }

            return response()->json([
                'is_eligible' => true,
                'max_allowed_amount' => $availableCredit,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'is_eligible' => false,
                'reason' => 'Terjadi kesalahan dalam validasi',
                'max_allowed_amount' => 0,
            ], 500);
        }
    }

    /**
     * Format currency helper
     */
    private function formatCurrency($amount)
    {
        return 'Rp ' . number_format($amount, 2, ',', '.');
    }
}
