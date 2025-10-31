<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_code',
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'city',
        'province',
        'postal_code',
        'tax_number',
        'bank_name',
        'bank_account',
        'bank_account_holder',
        'credit_limit',
        'payment_terms_days',
        'status',
        'notes',
        'branch_id',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public static function generateSupplierCode(string $branchCode): string
    {
        $prefix = $branchCode . 'SUP' . Carbon::now()->format('Y');
        $lastSupplier = Supplier::where('supplier_code', 'like', $prefix . '%')
            ->where('branch_id', Branch::where('code', $branchCode)->first()->id)
            ->latest()
            ->first();

        if ($lastSupplier) {
            $lastNumber = (int) substr($lastSupplier->supplier_code, -4);
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function getTotalPurchaseAmount(): float
    {
        return $this->purchaseOrders()
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');
    }

    public function getOutstandingAmount(): float
    {
        // Calculate outstanding amount based on purchase orders and payments
        $totalPurchases = $this->getTotalPurchaseAmount();
        // TODO: Subtract payments when payment module is implemented
        return $totalPurchases;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
