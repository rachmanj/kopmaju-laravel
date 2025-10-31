<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'product_id',
        'product_name',
        'product_sku',
        'unit',
        'quantity_ordered',
        'quantity_received',
        'unit_price',
        'discount_percentage',
        'discount_amount',
        'total_price',
        'notes',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function calculateTotalPrice(): float
    {
        $subtotal = $this->quantity_ordered * $this->unit_price;
        $discountAmount = $subtotal * ($this->discount_percentage / 100);
        return $subtotal - $discountAmount;
    }

    public function updateTotalPrice(): void
    {
        $this->total_price = $this->calculateTotalPrice();
        $this->discount_amount = $this->quantity_ordered * $this->unit_price * ($this->discount_percentage / 100);
        $this->save();
    }

    public function getRemainingQuantity(): int
    {
        return $this->quantity_ordered - $this->quantity_received;
    }

    public function isFullyReceived(): bool
    {
        return $this->quantity_received >= $this->quantity_ordered;
    }

    public function getReceivedPercentage(): float
    {
        if ($this->quantity_ordered == 0) {
            return 0;
        }

        return ($this->quantity_received / $this->quantity_ordered) * 100;
    }
}
