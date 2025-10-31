<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consignor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'company_name',
        'email',
        'phone',
        'address',
        'contact_person',
        'tax_id',
        'bank_account',
        'notes',
        'branch_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the branch that owns the consignor
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get the consignments for the consignor
     */
    public function consignments(): HasMany
    {
        return $this->hasMany(Consignment::class);
    }

    /**
     * Get active consignments
     */
    public function activeConsignments(): HasMany
    {
        return $this->hasMany(Consignment::class)->where('status', 'active');
    }

    /**
     * Scope for active consignors
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get display name (company name or personal name)
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->company_name ?: $this->name;
    }
}
