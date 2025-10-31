<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Illuminate\Support\Str;

class LoanApplication extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'application_number',
        'member_id',
        'loan_product_id',
        'branch_id',
        'requested_amount',
        'requested_term_months',
        'installment_frequency',
        'status',
        'purpose',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'disbursed_by',
        'disbursed_at',
        'notes',
    ];

    protected $casts = [
        'requested_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->application_number)) {
                $model->application_number = $model->generateApplicationNumber();
            }
        });
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function loanProduct()
    {
        return $this->belongsTo(LoanProduct::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function disbursedBy()
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function loan()
    {
        return $this->hasOne(Loan::class);
    }

    public function generateApplicationNumber()
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $branchCode = $this->branch?->code ?? 'HO';

        $lastApplication = static::where('application_number', 'like', "{$branchCode}LOAN{$year}{$month}%")
            ->orderBy('application_number', 'desc')
            ->first();

        if ($lastApplication) {
            $lastSequence = (int) substr($lastApplication->application_number, -4);
            $sequence = str_pad($lastSequence + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $sequence = '0001';
        }

        return "{$branchCode}LOAN{$year}{$month}{$sequence}";
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'requested_amount', 'approved_by', 'disbursed_by'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
