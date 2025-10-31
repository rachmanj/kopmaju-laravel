<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsignmentSale extends Model
{
    use HasFactory;

    protected $fillable = [
        'consignment_id',
        'consignment_item_id',
        'sale_date',
        'quantity_sold',
        'unit_price',
        'sale_amount',
        'commission_rate',
        'commission_amount',
        'customer_name',
        'customer_phone',
        'notes',
        'processed_by',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'quantity_sold' => 'integer',
        'unit_price' => 'decimal:2',
        'sale_amount' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    /**
     * Get the consignment that owns the sale
     */
    public function consignment(): BelongsTo
    {
        return $this->belongsTo(Consignment::class);
    }

    /**
     * Get the consignment item that owns the sale
     */
    public function consignmentItem(): BelongsTo
    {
        return $this->belongsTo(ConsignmentItem::class);
    }

    /**
     * Get the user who processed the sale
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Scope for date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('sale_date', [$startDate, $endDate]);
    }

    /**
     * Scope for specific consignment
     */
    public function scopeForConsignment($query, $consignmentId)
    {
        return $query->where('consignment_id', $consignmentId);
    }
}
