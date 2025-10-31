<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class KoperasiProfile extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'tagline',
        'address',
        'city',
        'province',
        'postal_code',
        'phone',
        'fax',
        'email',
        'website',
        'registration_number',
        'tax_id',
        'legal_entity_type',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'logo_path',
        'established_date',
        'description',
        'business_hours',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'established_date' => 'date',
        'business_hours' => 'array',
    ];

    /**
     * Get the user who created the profile.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated the profile.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the active koperasi profile (singleton pattern).
     */
    public static function getActiveProfile(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Get the logo URL.
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    /**
     * Get formatted address.
     */
    public function getFormattedAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->province,
            $this->postal_code,
        ]);

        return implode(', ', $parts);
    }

    /**
     * Get business hours as formatted string.
     */
    public function getFormattedBusinessHoursAttribute(): ?string
    {
        if (!$this->business_hours) {
            return null;
        }

        $formatted = [];
        foreach ($this->business_hours as $day => $hours) {
            if ($hours['open'] && $hours['close']) {
                $formatted[] = ucfirst($day) . ': ' . $hours['open'] . ' - ' . $hours['close'];
            } else {
                $formatted[] = ucfirst($day) . ': Tutup';
            }
        }

        return implode(' | ', $formatted);
    }

    /**
     * Scope to get active profiles.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get activity log options.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name',
                'tagline',
                'address',
                'city',
                'province',
                'postal_code',
                'phone',
                'fax',
                'email',
                'website',
                'registration_number',
                'tax_id',
                'legal_entity_type',
                'bank_name',
                'bank_account_number',
                'bank_account_name',
                'established_date',
                'description',
                'business_hours'
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
