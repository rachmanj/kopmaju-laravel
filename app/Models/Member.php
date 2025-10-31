<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Member extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'member_number',
        'name',
        'email',
        'phone',
        'address',
        'id_card_number',
        'date_of_birth',
        'gender',
        'occupation',
        'company_name',
        'monthly_income',
        'branch_id',
        'join_date',
        'status',
        'credit_limit',
        'notes',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_relationship',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'join_date' => 'date',
        'monthly_income' => 'decimal:2',
        'credit_limit' => 'decimal:2',
    ];

    /**
     * Get the branch that the member belongs to.
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the savings accounts for the member.
     */
    public function savingsAccounts(): HasMany
    {
        return $this->hasMany(SavingsAccount::class);
    }

    /**
     * Get the loans for the member.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Get activity log options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone', 'status', 'branch_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * Scope a query to only include active members.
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
     * Generate unique member number.
     */
    public static function generateMemberNumber($branchCode)
    {
        $year = date('Y');
        $month = date('m');

        // Get the last member number for this branch and year
        $lastMember = self::where('member_number', 'like', "{$branchCode}{$year}{$month}%")
            ->orderBy('member_number', 'desc')
            ->first();

        if ($lastMember) {
            $lastNumber = (int) substr($lastMember->member_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $branchCode . $year . $month . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get member's full name with member number.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->name} ({$this->member_number})";
    }

    /**
     * Get member's current credit balance
     */
    public function getCurrentCreditBalance(): float
    {
        return Sale::getMemberTotalCredit($this->id);
    }

    /**
     * Get member's available credit limit
     */
    public function getAvailableCreditLimit(): float
    {
        if (!$this->credit_limit) {
            return 0;
        }

        return $this->credit_limit - $this->getCurrentCreditBalance();
    }
}
