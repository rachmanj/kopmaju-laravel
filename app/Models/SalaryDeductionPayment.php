<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class SalaryDeductionPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_number',
        'sale_id',
        'member_id',
        'branch_id',
        'amount',
        'deduction_date',
        'payroll_period_start',
        'payroll_period_end',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'deduction_date' => 'date',
        'payroll_period_start' => 'date',
        'payroll_period_end' => 'date',
    ];

    /**
     * Get the sale associated with the payment.
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * Get the member associated with the payment.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the branch associated with the payment.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the user who created the payment.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate payment number
     */
    public static function generatePaymentNumber(string $branchCode): string
    {
        $prefix = $branchCode . 'SDP' . Carbon::now()->format('Ymd');
        $lastPayment = SalaryDeductionPayment::where('payment_number', 'like', $prefix . '%')
            ->latest()
            ->first();

        $nextNumber = $lastPayment ?
            (int) substr($lastPayment->payment_number, -4) + 1 : 1;

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get pending salary deduction payments for a member
     */
    public static function getPendingPayments(int $memberId): \Illuminate\Database\Eloquent\Collection
    {
        return SalaryDeductionPayment::where('member_id', $memberId)
            ->where('status', 'pending')
            ->orderBy('deduction_date', 'asc')
            ->get();
    }

    /**
     * Get total pending amount for a member
     */
    public static function getTotalPendingAmount(int $memberId): float
    {
        return SalaryDeductionPayment::where('member_id', $memberId)
            ->where('status', 'pending')
            ->sum('amount');
    }
}
