<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class JournalEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'entry_number',
        'branch_id',
        'created_by',
        'approved_by',
        'entry_date',
        'reference_type',
        'reference_id',
        'description',
        'notes',
        'total_debit',
        'total_credit',
        'status',
        'posted_at',
        'approved_at',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
        'posted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(JournalEntryItem::class);
    }

    public function reference()
    {
        if ($this->reference_type && $this->reference_id) {
            return $this->reference_type::find($this->reference_id);
        }
        return null;
    }

    public static function generateEntryNumber(string $branchCode): string
    {
        $prefix = $branchCode . 'JE' . Carbon::now()->format('Ymd');
        $lastEntry = JournalEntry::where('entry_number', 'like', $prefix . '%')
            ->latest()
            ->first();

        if ($lastEntry) {
            $lastNumber = (int) substr($lastEntry->entry_number, -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function calculateTotals(): array
    {
        $totalDebit = $this->items->sum('debit_amount');
        $totalCredit = $this->items->sum('credit_amount');

        return [
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'is_balanced' => $totalDebit === $totalCredit,
        ];
    }

    public function updateTotals(): void
    {
        $totals = $this->calculateTotals();

        $this->update([
            'total_debit' => $totals['total_debit'],
            'total_credit' => $totals['total_credit'],
        ]);
    }

    public function isBalanced(): bool
    {
        return $this->total_debit === $this->total_credit;
    }

    public function canBePosted(): bool
    {
        return $this->status === 'draft' &&
            $this->isBalanced() &&
            $this->items()->count() > 0;
    }

    public function canBeReversed(): bool
    {
        return $this->status === 'posted';
    }

    public function post(): bool
    {
        if (!$this->canBePosted()) {
            return false;
        }

        return $this->update([
            'status' => 'posted',
            'posted_at' => now(),
        ]);
    }

    public function reverse(): bool
    {
        if (!$this->canBeReversed()) {
            return false;
        }

        return $this->update([
            'status' => 'reversed',
        ]);
    }

    public function approve(int $approvedBy): bool
    {
        if ($this->status !== 'draft') {
            return false;
        }

        return $this->update([
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);
    }

    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeReversed($query)
    {
        return $query->where('status', 'reversed');
    }

    public function scopeByBranch($query, int $branchId)
    {
        return $query->where('branch_id', $branchId);
    }

    public function scopeByDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('entry_date', [$startDate, $endDate]);
    }

    public function scopeByReference($query, string $referenceType, int $referenceId)
    {
        return $query->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId);
    }

    public static function getStatuses(): array
    {
        return [
            'draft' => 'Draft',
            'posted' => 'Posted',
            'reversed' => 'Reversed',
        ];
    }
}
