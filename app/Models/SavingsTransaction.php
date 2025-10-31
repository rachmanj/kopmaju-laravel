<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class SavingsTransaction extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'transaction_number',
        'savings_account_id',
        'member_id',
        'branch_id',
        'processed_by',
        'transaction_type',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'notes',
        'status',
        'payment_method',
        'reference_number',
        'transaction_date',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'transaction_date' => 'date',
        'processed_at' => 'datetime',
    ];

    /**
     * Get the savings account that owns the transaction.
     */
    public function savingsAccount(): BelongsTo
    {
        return $this->belongsTo(SavingsAccount::class);
    }

    /**
     * Get the member that owns the transaction.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the branch that owns the transaction.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the user who processed the transaction.
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Get activity log options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['amount', 'status', 'description'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Scope a query to only include completed transactions.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include pending transactions.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to filter by transaction type.
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('transaction_type', $type);
    }

    /**
     * Scope a query to filter by branch.
     */
    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    /**
     * Generate unique transaction number.
     */
    public static function generateTransactionNumber($branchCode, $transactionType)
    {
        $year = date('Y');
        $month = date('m');
        $day = date('d');

        // Get the last transaction number for this branch and type today
        $lastTransaction = self::where('transaction_number', 'like', "{$branchCode}{$transactionType}{$year}{$month}{$day}%")
            ->orderBy('transaction_number', 'desc')
            ->first();

        if ($lastTransaction) {
            $lastNumber = (int) substr($lastTransaction->transaction_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $branchCode . $transactionType . $year . $month . $day . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get formatted amount.
     */
    public function getFormattedAmountAttribute(): string
    {
        $prefix = in_array($this->transaction_type, ['deposit', 'interest_credit', 'transfer_in']) ? '+' : '-';
        return $prefix . 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    /**
     * Get transaction type display name.
     */
    public function getTransactionTypeDisplayAttribute(): string
    {
        $types = [
            'deposit' => 'Setoran',
            'withdrawal' => 'Penarikan',
            'interest_credit' => 'Bunga',
            'penalty' => 'Denda',
            'transfer_in' => 'Transfer Masuk',
            'transfer_out' => 'Transfer Keluar',
            'adjustment' => 'Penyesuaian',
        ];

        return $types[$this->transaction_type] ?? $this->transaction_type;
    }

    /**
     * Get status display name.
     */
    public function getStatusDisplayAttribute(): string
    {
        $statuses = [
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'completed' => 'Selesai',
        ];

        return $statuses[$this->status] ?? $this->status;
    }

    /**
     * Check if transaction is a credit (increases balance).
     */
    public function isCredit(): bool
    {
        return in_array($this->transaction_type, ['deposit', 'interest_credit', 'transfer_in']);
    }

    /**
     * Check if transaction is a debit (decreases balance).
     */
    public function isDebit(): bool
    {
        return in_array($this->transaction_type, ['withdrawal', 'penalty', 'transfer_out']);
    }
}
