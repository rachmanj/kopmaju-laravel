<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsignmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'consignment_id',
        'product_name',
        'description',
        'quantity',
        'unit_price',
        'total_value',
        'remaining_quantity',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'remaining_quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_value' => 'decimal:2',
    ];

    /**
     * Get the consignment that owns the item
     */
    public function consignment(): BelongsTo
    {
        return $this->belongsTo(Consignment::class);
    }

    /**
     * Get sold quantity
     */
    public function getSoldQuantityAttribute(): int
    {
        return $this->quantity - $this->remaining_quantity;
    }

    /**
     * Get sold value
     */
    public function getSoldValueAttribute(): float
    {
        return $this->sold_quantity * $this->unit_price;
    }

    /**
     * Get remaining value
     */
    public function getRemainingValueAttribute(): float
    {
        return $this->remaining_quantity * $this->unit_price;
    }

    /**
     * Check if item is fully sold
     */
    public function isFullySold(): bool
    {
        return $this->remaining_quantity === 0;
    }

    /**
     * Check if item is partially sold
     */
    public function isPartiallySold(): bool
    {
        return $this->remaining_quantity > 0 && $this->remaining_quantity < $this->quantity;
    }

    /**
     * Scope for available items
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    /**
     * Scope for sold items
     */
    public function scopeSold($query)
    {
        return $query->where('status', 'sold');
    }

    /**
     * Scope for returned items
     */
    public function scopeReturned($query)
    {
        return $query->where('status', 'returned');
    }
}
