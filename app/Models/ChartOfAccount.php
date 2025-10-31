<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Carbon\Carbon;

class ChartOfAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_code',
        'account_name',
        'description',
        'account_type',
        'account_subtype',
        'normal_balance',
        'parent_account_id',
        // REMOVED: 'branch_id',
        'is_active',
        'is_system_account',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_system_account' => 'boolean',
    ];

    // REMOVED: branch relationship - accounts are now shared across branches

    public function parentAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'parent_account_id');
    }

    public function childAccounts(): HasMany
    {
        return $this->hasMany(ChartOfAccount::class, 'parent_account_id');
    }

    public function journalEntryItems(): HasMany
    {
        return $this->hasMany(JournalEntryItem::class);
    }

    public function getBalanceByBranch($branchId = null, $dateFrom = null, $dateTo = null): float
    {
        $query = $this->journalEntryItems()
            ->whereHas('journalEntry', function ($q) use ($branchId, $dateFrom, $dateTo) {
                $q->where('status', 'posted');
                
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }
                
                if ($dateFrom && $dateTo) {
                    $q->whereBetween('entry_date', [$dateFrom, $dateTo]);
                }
            });

        $debitTotal = $query->sum('debit_amount');
        $creditTotal = $query->sum('credit_amount');

        return $this->normal_balance === 'debit'
            ? $debitTotal - $creditTotal
            : $creditTotal - $debitTotal;
    }

    public function getBalanceAttribute(): float
    {
        return $this->getBalanceByBranch(); // Default to consolidated view
    }

    public function getFormattedBalanceAttribute(): string
    {
        return number_format($this->balance, 2, ',', '.');
    }

    public function isDebitAccount(): bool
    {
        return $this->normal_balance === 'debit';
    }

    public function isCreditAccount(): bool
    {
        return $this->normal_balance === 'credit';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, string $accountType)
    {
        return $query->where('account_type', $accountType);
    }

    // REMOVED: scopeByBranch - accounts are now shared across branches

    public static function getAccountTypes(): array
    {
        return [
            'asset' => 'Aset',
            'liability' => 'Kewajiban',
            'equity' => 'Ekuitas',
            'revenue' => 'Pendapatan',
            'expense' => 'Beban',
        ];
    }

    public static function getAccountSubtypes(): array
    {
        return [
            // Assets
            'current_asset' => 'Aset Lancar',
            'fixed_asset' => 'Aset Tetap',
            'other_asset' => 'Aset Lainnya',
            // Liabilities
            'current_liability' => 'Kewajiban Lancar',
            'long_term_liability' => 'Kewajiban Jangka Panjang',
            'other_liability' => 'Kewajiban Lainnya',
            // Equity
            'member_equity' => 'Ekuitas Anggota',
            'retained_earnings' => 'Laba Ditahan',
            'other_equity' => 'Ekuitas Lainnya',
            // Revenue
            'operating_revenue' => 'Pendapatan Operasional',
            'non_operating_revenue' => 'Pendapatan Non-Operasional',
            'other_revenue' => 'Pendapatan Lainnya',
            // Expenses
            'operating_expense' => 'Beban Operasional',
            'non_operating_expense' => 'Beban Non-Operasional',
            'other_expense' => 'Beban Lainnya',
        ];
    }

    public static function getNormalBalances(): array
    {
        return [
            'debit' => 'Debit',
            'credit' => 'Kredit',
        ];
    }
}
