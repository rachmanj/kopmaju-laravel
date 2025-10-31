<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_number',
        'member_id',
        'branch_id',
        'user_id',
        'pos_session_id',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'amount_paid',
        'change_amount',
        'payment_method',
        'credit_limit',
        'credit_due_date',
        'credit_status',
        'credit_notes',
        'status',
        'notes',
        'sale_date',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'credit_limit' => 'decimal:2',
        'credit_due_date' => 'date',
        'sale_date' => 'datetime',
    ];

    /**
     * Get the member associated with the sale.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the branch associated with the sale.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the user (cashier) associated with the sale.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the sales items for the sale.
     */
    public function items(): HasMany
    {
        return $this->hasMany(SalesItem::class);
    }

    /**
     * Get the POS session associated with the sale.
     */
    public function posSession(): BelongsTo
    {
        return $this->belongsTo(PosSession::class);
    }

    /**
     * Get the split payments for the sale.
     */
    public function splitPayments(): HasMany
    {
        return $this->hasMany(SplitPayment::class);
    }

    /**
     * Generate sale number
     */
    public static function generateSaleNumber(string $branchCode): string
    {
        $prefix = $branchCode . 'SALE' . Carbon::now()->format('Ymd');
        $lastSale = Sale::where('sale_number', 'like', $prefix . '%')
            ->latest()
            ->first();

        $nextNumber = $lastSale ?
            (int) substr($lastSale->sale_number, -4) + 1 : 1;

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Calculate totals for the sale
     */
    public function calculateTotals(): array
    {
        $subtotal = $this->items->sum('total_price');
        $discountAmount = $this->discount_amount ?? 0;
        $taxAmount = $this->tax_amount ?? 0;
        $totalAmount = $subtotal - $discountAmount + $taxAmount;

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Check if this is a credit sale
     */
    public function isCreditSale(): bool
    {
        return $this->payment_method === 'credit' && $this->credit_status !== null;
    }

    /**
     * Get credit sales for a member
     */
    public static function getMemberCreditSales(int $memberId): \Illuminate\Database\Eloquent\Collection
    {
        return Sale::where('member_id', $memberId)
            ->where('payment_method', 'credit')
            ->where('credit_status', 'approved')
            ->where('status', 'completed')
            ->get();
    }

    /**
     * Calculate total credit amount for a member
     */
    public static function getMemberTotalCredit(int $memberId): float
    {
        return Sale::where('member_id', $memberId)
            ->where('payment_method', 'credit')
            ->where('credit_status', 'approved')
            ->where('status', 'completed')
            ->sum('total_amount');
    }
}
