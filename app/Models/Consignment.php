<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'consignment_number',
        'consignor_id',
        'branch_id',
        'consignment_date',
        'expected_return_date',
        'return_date',
        'commission_rate',
        'total_value',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'consignment_date' => 'date',
        'expected_return_date' => 'date',
        'return_date' => 'date',
        'commission_rate' => 'decimal:2',
        'total_value' => 'decimal:2',
    ];

    /**
     * Get the consignor that owns the consignment
     */
    public function consignor(): BelongsTo
    {
        return $this->belongsTo(Consignor::class);
    }

    /**
     * Get the branch that owns the consignment
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the user who created the consignment
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the items for the consignment
     */
    public function items(): HasMany
    {
        return $this->hasMany(ConsignmentItem::class);
    }

    /**
     * Get the sales for the consignment
     */
    public function sales(): HasMany
    {
        return $this->hasMany(ConsignmentSale::class);
    }

    /**
     * Get available items
     */
    public function availableItems(): HasMany
    {
        return $this->hasMany(ConsignmentItem::class)->where('status', 'available');
    }

    /**
     * Get sold items
     */
    public function soldItems(): HasMany
    {
        return $this->hasMany(ConsignmentItem::class)->where('status', 'sold');
    }

    /**
     * Get returned items
     */
    public function returnedItems(): HasMany
    {
        return $this->hasMany(ConsignmentItem::class)->where('status', 'returned');
    }

    /**
     * Check if consignment is overdue
     */
    public function isOverdue(): bool
    {
        return $this->status === 'active' && $this->expected_return_date < now();
    }

    /**
     * Get total sold value
     */
    public function getTotalSoldValueAttribute(): float
    {
        return $this->sales()->sum('sale_amount');
    }

    /**
     * Get total commission earned
     */
    public function getTotalCommissionEarnedAttribute(): float
    {
        return $this->sales()->sum(DB::raw('sale_amount * commission_rate / 100'));
    }

    /**
     * Get remaining value
     */
    public function getRemainingValueAttribute(): float
    {
        return $this->total_value - $this->total_sold_value;
    }

    /**
     * Scope for active consignments
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for completed consignments
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for overdue consignments
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'active')
            ->where('expected_return_date', '<', now());
    }
}
