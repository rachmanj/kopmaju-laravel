<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class SavingsType extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'code',
        'description',
        'minimum_balance',
        'interest_rate',
        'interest_calculation',
        'minimum_deposit',
        'maximum_deposit',
        'minimum_withdrawal',
        'maximum_withdrawal',
        'withdrawal_limit_per_day',
        'withdrawal_limit_per_month',
        'requires_approval',
        'allows_partial_withdrawal',
        'is_active',
    ];

    protected $casts = [
        'minimum_balance' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'minimum_deposit' => 'integer',
        'maximum_deposit' => 'integer',
        'minimum_withdrawal' => 'integer',
        'maximum_withdrawal' => 'integer',
        'withdrawal_limit_per_day' => 'integer',
        'withdrawal_limit_per_month' => 'integer',
        'requires_approval' => 'boolean',
        'allows_partial_withdrawal' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the savings accounts for this type.
     */
    public function savingsAccounts(): HasMany
    {
        return $this->hasMany(SavingsAccount::class);
    }

    /**
     * Get activity log options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'code', 'interest_rate', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Scope a query to only include active savings types.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get formatted interest rate.
     */
    public function getFormattedInterestRateAttribute(): string
    {
        return number_format($this->interest_rate, 2) . '%';
    }

    /**
     * Check if withdrawal requires approval.
     */
    public function requiresWithdrawalApproval(): bool
    {
        return $this->requires_approval;
    }

    /**
     * Check if partial withdrawal is allowed.
     */
    public function allowsPartialWithdrawal(): bool
    {
        return $this->allows_partial_withdrawal;
    }
}
