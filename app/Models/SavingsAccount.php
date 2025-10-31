<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class SavingsAccount extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'account_number',
        'member_id',
        'savings_type_id',
        'branch_id',
        'current_balance',
        'available_balance',
        'pending_balance',
        'opening_date',
        'last_transaction_date',
        'last_interest_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'current_balance' => 'decimal:2',
        'available_balance' => 'decimal:2',
        'pending_balance' => 'decimal:2',
        'opening_date' => 'date',
        'last_transaction_date' => 'date',
        'last_interest_date' => 'date',
    ];

    /**
     * Get the member that owns the savings account.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Get the savings type for this account.
     */
    public function savingsType(): BelongsTo
    {
        return $this->belongsTo(SavingsType::class);
    }

    /**
     * Get the branch that owns the savings account.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the transactions for this savings account.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(SavingsTransaction::class);
    }

    /**
     * Get activity log options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['current_balance', 'status', 'notes'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Scope a query to only include active accounts.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope a query to filter by branch.
     */
    public function scopeForBranch($query, $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    /**
     * Generate unique account number.
     */
    public static function generateAccountNumber($branchCode, $savingsTypeCode)
    {
        $year = date('Y');
        $month = date('m');

        // Get the last account number for this branch and savings type
        $lastAccount = self::where('account_number', 'like', "{$branchCode}{$savingsTypeCode}{$year}{$month}%")
            ->orderBy('account_number', 'desc')
            ->first();

        if ($lastAccount) {
            $lastNumber = (int) substr($lastAccount->account_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $branchCode . $savingsTypeCode . $year . $month . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Check if account can make withdrawal.
     */
    public function canWithdraw($amount): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($amount > $this->available_balance) {
            return false;
        }

        $savingsType = $this->savingsType;

        if ($amount < $savingsType->minimum_withdrawal) {
            return false;
        }

        if ($savingsType->maximum_withdrawal && $amount > $savingsType->maximum_withdrawal) {
            return false;
        }

        return true;
    }

    /**
     * Check if account can make deposit.
     */
    public function canDeposit($amount): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        $savingsType = $this->savingsType;

        if ($amount < $savingsType->minimum_deposit) {
            return false;
        }

        if ($savingsType->maximum_deposit && $amount > $savingsType->maximum_deposit) {
            return false;
        }

        return true;
    }

    /**
     * Get formatted balance.
     */
    public function getFormattedBalanceAttribute(): string
    {
        return 'Rp ' . number_format($this->current_balance, 0, ',', '.');
    }

    /**
     * Get account display name.
     */
    public function getDisplayNameAttribute(): string
    {
        return "{$this->account_number} - {$this->member->name}";
    }
}
