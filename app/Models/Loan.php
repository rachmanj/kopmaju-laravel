<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Carbon\Carbon;

class Loan extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'loan_number',
        'loan_application_id',
        'member_id',
        'loan_product_id',
        'branch_id',
        'principal_amount',
        'interest_rate',
        'interest_type',
        'term_months',
        'installment_frequency',
        'installment_amount',
        'total_amount',
        'paid_amount',
        'outstanding_amount',
        'total_installments',
        'paid_installments',
        'status',
        'disbursement_date',
        'maturity_date',
        'last_payment_date',
        'next_payment_due',
        'late_payment_penalty',
        'notes',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'installment_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'outstanding_amount' => 'decimal:2',
        'late_payment_penalty' => 'decimal:2',
        'disbursement_date' => 'date',
        'maturity_date' => 'date',
        'last_payment_date' => 'date',
        'next_payment_due' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->loan_number)) {
                $model->loan_number = $model->generateLoanNumber();
            }
        });
    }

    public function loanApplication()
    {
        return $this->belongsTo(LoanApplication::class);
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

    public function installments()
    {
        return $this->hasMany(LoanInstallment::class);
    }

    public function payments()
    {
        return $this->hasMany(LoanPayment::class);
    }

    public function generateLoanNumber()
    {
        $year = now()->format('Y');
        $month = now()->format('m');
        $branchCode = $this->branch?->code ?? 'HO';

        $lastLoan = static::where('loan_number', 'like', "{$branchCode}LOAN{$year}{$month}%")
            ->orderBy('loan_number', 'desc')
            ->first();

        if ($lastLoan) {
            $lastSequence = (int) substr($lastLoan->loan_number, -4);
            $sequence = str_pad($lastSequence + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $sequence = '0001';
        }

        return "{$branchCode}LOAN{$year}{$month}{$sequence}";
    }

    public function isOverdue()
    {
        return $this->next_payment_due && $this->next_payment_due < now()->toDateString();
    }

    public function calculateOutstandingAmount()
    {
        $totalPaid = $this->payments()->sum('amount');
        return $this->total_amount - $totalPaid;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'paid_amount', 'outstanding_amount', 'next_payment_due'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
