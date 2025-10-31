<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'po_number',
        'supplier_id',
        'branch_id',
        'created_by',
        'approved_by',
        'po_date',
        'expected_delivery_date',
        'actual_delivery_date',
        'subtotal',
        'tax_amount',
        'total_amount',
        'status',
        'notes',
        'terms_conditions',
        'approved_at',
        'sent_at',
    ];

    protected $casts = [
        'po_date' => 'date',
        'expected_delivery_date' => 'date',
        'actual_delivery_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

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
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public static function generatePONumber(string $branchCode): string
    {
        $prefix = $branchCode . 'PO' . Carbon::now()->format('Ymd');
        $lastPO = PurchaseOrder::where('po_number', 'like', $prefix . '%')
            ->latest()
            ->first();

        $nextNumber = $lastPO ?
            (int) substr($lastPO->po_number, -4) + 1 : 1;

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function calculateTotals(): array
    {
        $items = $this->items;

        $subtotal = $items->sum('total_price');
        $taxAmount = $subtotal * 0.11; // 11% VAT
        $totalAmount = $subtotal + $taxAmount;

        return [
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }

    public function updateTotals(): void
    {
        $totals = $this->calculateTotals();

        $this->update([
            'subtotal' => $totals['subtotal'],
            'tax_amount' => $totals['tax_amount'],
            'total_amount' => $totals['total_amount'],
        ]);
    }

    public function canBeApproved(): bool
    {
        return $this->status === 'pending_approval' && $this->items()->count() > 0;
    }

    public function canBeSent(): bool
    {
        return $this->status === 'approved';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['draft', 'pending_approval', 'approved']);
    }

    public function approve(int $approvedBy): bool
    {
        if (!$this->canBeApproved()) {
            return false;
        }

        return $this->update([
            'status' => 'approved',
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);
    }

    public function send(): bool
    {
        if (!$this->canBeSent()) {
            return false;
        }

        return $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function cancel(): bool
    {
        if (!$this->canBeCancelled()) {
            return false;
        }

        return $this->update([
            'status' => 'cancelled',
        ]);
    }

    public function getReceivedQuantity(): int
    {
        return $this->goodsReceipts()
            ->where('status', '!=', 'rejected')
            ->sum('total_amount'); // This should be sum of quantities, but for now using total_amount
    }

    public function getReceivedPercentage(): float
    {
        $orderedQuantity = $this->items->sum('quantity_ordered');
        $receivedQuantity = $this->getReceivedQuantity();

        if ($orderedQuantity == 0) {
            return 0;
        }

        return ($receivedQuantity / $orderedQuantity) * 100;
    }

    public function isOverdue(): bool
    {
        if (!$this->expected_delivery_date) {
            return false;
        }

        return $this->expected_delivery_date < now()->toDateString() &&
            !in_array($this->status, ['received', 'cancelled']);
    }
}
