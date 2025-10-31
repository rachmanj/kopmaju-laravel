<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use Carbon\Carbon;

class LoanInstallment extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'loan_id',
        'installment_number',
        'due_date',
        'principal_amount',
        'interest_amount',
        'total_amount',
        'paid_amount',
        'outstanding_amount',
        'penalty_amount',
        'status',
        'paid_date',
        'notes',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'outstanding_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'date',
    ];

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    public function isOverdue()
    {
        return $this->due_date < now()->toDateString() && $this->status !== 'paid';
    }

    public function calculatePenalty($penaltyRate)
    {
        if ($this->isOverdue()) {
            $daysOverdue = now()->diffInDays($this->due_date);
            $dailyPenalty = ($this->total_amount * $penaltyRate) / 100;
            return $dailyPenalty * $daysOverdue;
        }
        return 0;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'paid_amount', 'penalty_amount'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
