<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Carbon\Carbon;

class CashDrawerTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'cash_drawer_session_id',
        'transaction_type',
        'amount',
        'reference_type',
        'reference_id',
        'description',
        'processed_by',
        'transaction_time',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_time' => 'datetime',
    ];

    /**
     * Get the cash drawer session associated with the transaction.
     */
    public function cashDrawerSession(): BelongsTo
    {
        return $this->belongsTo(CashDrawerSession::class);
    }

    /**
     * Get the user who processed the transaction.
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Get the reference model (polymorphic relationship).
     */
    public function reference(): MorphTo
    {
        return $this->morphTo('reference', 'reference_type', 'reference_id');
    }

    /**
     * Check if this is a cash-in transaction
     */
    public function isCashIn(): bool
    {
        return in_array($this->transaction_type, ['sale', 'deposit', 'adjustment']) && $this->amount > 0;
    }

    /**
     * Check if this is a cash-out transaction
     */
    public function isCashOut(): bool
    {
        return in_array($this->transaction_type, ['refund', 'withdrawal', 'transfer', 'adjustment']) && $this->amount > 0;
    }

    /**
     * Get transaction type label
     */
    public function getTransactionTypeLabel(): string
    {
        return match ($this->transaction_type) {
            'sale' => 'Penjualan Tunai',
            'refund' => 'Pengembalian',
            'withdrawal' => 'Penarikan',
            'deposit' => 'Setoran',
            'adjustment' => 'Penyesuaian',
            'transfer' => 'Transfer',
            'opening' => 'Pembukaan',
            'closing' => 'Penutupan',
            default => 'Transaksi Lainnya',
        };
    }

    /**
     * Get formatted amount with sign
     */
    public function getFormattedAmount(): string
    {
        $sign = $this->isCashIn() ? '+' : '-';
        return $sign . 'Rp ' . number_format(abs($this->amount), 0, ',', '.');
    }

    /**
     * Scope for cash-in transactions
     */
    public function scopeCashIn($query)
    {
        return $query->whereIn('transaction_type', ['sale', 'deposit', 'adjustment'])
            ->where('amount', '>', 0);
    }

    /**
     * Scope for cash-out transactions
     */
    public function scopeCashOut($query)
    {
        return $query->whereIn('transaction_type', ['refund', 'withdrawal', 'transfer', 'adjustment'])
            ->where('amount', '>', 0);
    }

    /**
     * Scope for specific transaction type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('transaction_type', $type);
    }

    /**
     * Scope for date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_time', [$startDate, $endDate]);
    }

    /**
     * Get transaction summary for a session
     */
    public static function getSessionSummary(int $sessionId): array
    {
        $transactions = self::where('cash_drawer_session_id', $sessionId)->get();

        return [
            'total_cash_in' => $transactions->cashIn()->sum('amount'),
            'total_cash_out' => $transactions->cashOut()->sum('amount'),
            'total_sales' => $transactions->ofType('sale')->sum('amount'),
            'total_refunds' => $transactions->ofType('refund')->sum('amount'),
            'total_withdrawals' => $transactions->ofType('withdrawal')->sum('amount'),
            'total_deposits' => $transactions->ofType('deposit')->sum('amount'),
            'total_adjustments' => $transactions->ofType('adjustment')->sum('amount'),
            'transaction_count' => $transactions->count(),
        ];
    }
}
