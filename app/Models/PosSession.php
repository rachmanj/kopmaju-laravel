<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class PosSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_number',
        'user_id',
        'branch_id',
        'open_time',
        'close_time',
        'opening_balance',
        'closing_balance',
        'expected_balance',
        'difference_amount',
        'total_transactions',
        'total_sales',
        'total_cash_sales',
        'total_card_sales',
        'total_transfer_sales',
        'total_credit_sales',
        'status',
        'notes',
    ];

    protected $casts = [
        'open_time' => 'datetime',
        'close_time' => 'datetime',
        'opening_balance' => 'decimal:2',
        'closing_balance' => 'decimal:2',
        'expected_balance' => 'decimal:2',
        'difference_amount' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'total_cash_sales' => 'decimal:2',
        'total_card_sales' => 'decimal:2',
        'total_transfer_sales' => 'decimal:2',
        'total_credit_sales' => 'decimal:2',
    ];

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
     * Get the cash drawer session for this POS session.
     */
    public function cashDrawerSession(): HasOne
    {
        return $this->hasOne(CashDrawerSession::class, 'pos_session_id');
    }

    /**
     * Get the sales for this session.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'pos_session_id');
    }

    /**
     * Generate session number
     */
    public static function generateSessionNumber(string $branchCode): string
    {
        $prefix = $branchCode . 'SES' . Carbon::now()->format('Ymd');
        $lastSession = PosSession::where('session_number', 'like', $prefix . '%')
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
        $sales = $this->sales()->where('status', 'completed')->get();

        $totalTransactions = $sales->count();
        $totalSales = $sales->sum('total_amount');
        $totalCashSales = $sales->where('payment_method', 'cash')->sum('total_amount');
        $totalCardSales = $sales->where('payment_method', 'card')->sum('total_amount');
        $totalTransferSales = $sales->where('payment_method', 'transfer')->sum('total_amount');
        $totalCreditSales = $sales->where('payment_method', 'credit')->sum('total_amount');

        $expectedBalance = $this->opening_balance + $totalCashSales;
        $differenceAmount = $this->closing_balance ?
            $this->closing_balance - $expectedBalance : null;

        return [
            'total_transactions' => $totalTransactions,
            'total_sales' => $totalSales,
            'total_cash_sales' => $totalCashSales,
            'total_card_sales' => $totalCardSales,
            'total_transfer_sales' => $totalTransferSales,
            'total_credit_sales' => $totalCreditSales,
            'expected_balance' => $expectedBalance,
            'difference_amount' => $differenceAmount,
        ];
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
     * Get active session for user
     */
    public static function getActiveSession(int $userId, int $branchId): ?PosSession
    {
        return PosSession::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->first();
    }

    /**
     * Get today's sessions for user
     */
    public static function getTodaySessions(int $userId, int $branchId): \Illuminate\Database\Eloquent\Collection
    {
        return PosSession::where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->whereDate('open_time', Carbon::today())
            ->orderBy('open_time', 'desc')
            ->get();
    }
}
