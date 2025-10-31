<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class CashDrawerSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_number',
        'pos_session_id',
        'user_id',
        'branch_id',
        'open_time',
        'close_time',
        'opening_balance',
        'closing_balance',
        'expected_balance',
        'variance_amount',
        'total_cash_in',
        'total_cash_out',
        'total_transactions',
        'status',
        'notes',
    ];

    protected $casts = [
        'open_time' => 'datetime',
        'close_time' => 'datetime',
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'expected_balance' => 'decimal:2',
        'variance_amount' => 'decimal:2',
        'total_cash_in' => 'decimal:2',
        'total_cash_out' => 'decimal:2',
    ];

    /**
     * Get the POS session associated with the cash drawer session.
     */
    public function posSession(): BelongsTo
    {
        return $this->belongsTo(PosSession::class);
    }

    /**
     * Get the user (cashier) associated with the session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the branch associated with the session.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the cash drawer transactions for this session.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(CashDrawerTransaction::class);
    }

    /**
     * Generate session number
     */
    public static function generateSessionNumber(string $branchCode): string
    {
        $prefix = $branchCode . 'CDS' . Carbon::now()->format('Ymd');
        $lastSession = CashDrawerSession::where('session_number', 'like', $prefix . '%')
            ->latest()
            ->first();

        $nextNumber = $lastSession ?
            (int) substr($lastSession->session_number, -4) + 1 : 1;

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Calculate session totals
     */
    public function calculateTotals(): array
    {
        $transactions = $this->transactions;

        $totalCashIn = $transactions->whereIn('transaction_type', ['sale', 'deposit', 'adjustment'])
            ->where('amount', '>', 0)
            ->sum('amount');

        $totalCashOut = $transactions->whereIn('transaction_type', ['refund', 'withdrawal', 'transfer', 'adjustment'])
            ->where('amount', '>', 0)
            ->sum('amount');

        $totalTransactions = $transactions->whereIn('transaction_type', ['sale', 'refund', 'withdrawal', 'deposit', 'adjustment', 'transfer'])
            ->count();

        $expectedBalance = $this->opening_balance + $totalCashIn - $totalCashOut;
        $varianceAmount = $this->closing_balance ?
            $this->closing_balance - $expectedBalance : null;

        return [
            'total_cash_in' => $totalCashIn,
            'total_cash_out' => $totalCashOut,
            'total_transactions' => $totalTransactions,
            'expected_balance' => $expectedBalance,
            'variance_amount' => $varianceAmount,
        ];
    }

    /**
     * Get current drawer balance
     */
    public function getCurrentBalance(): float
    {
        $totals = $this->calculateTotals();
        return $this->opening_balance + $totals['total_cash_in'] - $totals['total_cash_out'];
    }

    /**
     * Check if session is open
     */
    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /**
     * Check if session is closed
     */
    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    /**
     * Get active cash drawer session for user
     */
    public static function getActiveSession(int $userId, int $branchId): ?CashDrawerSession
    {
        return CashDrawerSession::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->first();
    }

    /**
     * Get cash drawer session by POS session
     */
    public static function getByPosSession(int $posSessionId): ?CashDrawerSession
    {
        return CashDrawerSession::where('pos_session_id', $posSessionId)
            ->where('status', 'open')
            ->first();
    }

    /**
     * Record cash transaction
     */
    public function recordTransaction(
        string $transactionType,
        float $amount,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null,
        ?int $processedBy = null
    ): CashDrawerTransaction {
        $transaction = $this->transactions()->create([
            'transaction_type' => $transactionType,
            'amount' => $amount,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'description' => $description,
            'processed_by' => $processedBy ?? auth()->id(),
            'transaction_time' => Carbon::now(),
        ]);

        // Update session totals
        $totals = $this->calculateTotals();
        $this->update([
            'total_cash_in' => $totals['total_cash_in'],
            'total_cash_out' => $totals['total_cash_out'],
            'total_transactions' => $totals['total_transactions'],
            'expected_balance' => $totals['expected_balance'],
        ]);

        return $transaction;
    }

    /**
     * Close the cash drawer session
     */
    public function closeSession(float $closingBalance, ?string $notes = null): void
    {
        $totals = $this->calculateTotals();

        $this->update([
            'close_time' => Carbon::now(),
            'closing_balance' => $closingBalance,
            'expected_balance' => $totals['expected_balance'],
            'variance_amount' => $closingBalance - $totals['expected_balance'],
            'status' => 'closed',
            'notes' => $notes,
        ]);

        // Record closing transaction
        $this->recordTransaction(
            'closing',
            $closingBalance,
            null,
            null,
            'Cash drawer closed',
            auth()->id()
        );
    }
}
