<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanApplication;
use App\Models\LoanInstallment;
use Carbon\Carbon;

class LoanService
{
    /**
     * Calculate loan details based on product and application data
     */
    public function calculateLoanDetails(LoanApplication $application): array
    {
        $product = $application->loanProduct;
        $principal = $application->requested_amount;
        $termMonths = $application->requested_term_months;
        $interestRate = $product->interest_rate;
        $interestType = $product->interest_type;

        // Calculate total interest
        if ($interestType === 'flat_rate') {
            $totalInterest = $this->calculateFlatRateInterest($principal, $interestRate, $termMonths);
        } else {
            $totalInterest = $this->calculateDecliningBalanceInterest($principal, $interestRate, $termMonths);
        }

        // Calculate installment amount
        $installmentAmount = $this->calculateInstallmentAmount($principal, $totalInterest, $termMonths);
        $totalAmount = $principal + $totalInterest;

        // Calculate dates
        $disbursementDate = now()->toDateString();
        $maturityDate = Carbon::parse($disbursementDate)->addMonths($termMonths)->toDateString();

        return [
            'principal_amount' => $principal,
            'interest_rate' => $interestRate,
            'interest_type' => $interestType,
            'term_months' => $termMonths,
            'total_interest' => $totalInterest,
            'total_amount' => $totalAmount,
            'installment_amount' => $installmentAmount,
            'disbursement_date' => $disbursementDate,
            'maturity_date' => $maturityDate,
            'total_installments' => $termMonths,
        ];
    }

    /**
     * Calculate flat rate interest
     */
    private function calculateFlatRateInterest(float $principal, float $rate, int $termMonths): float
    {
        $monthlyRate = $rate / 12 / 100;
        return $principal * $monthlyRate * $termMonths;
    }

    /**
     * Calculate declining balance interest
     */
    private function calculateDecliningBalanceInterest(float $principal, float $rate, int $termMonths): float
    {
        $monthlyRate = $rate / 12 / 100;
        $monthlyPayment = $principal * ($monthlyRate * pow(1 + $monthlyRate, $termMonths)) / (pow(1 + $monthlyRate, $termMonths) - 1);
        return ($monthlyPayment * $termMonths) - $principal;
    }

    /**
     * Calculate installment amount
     */
    private function calculateInstallmentAmount(float $principal, float $totalInterest, int $termMonths): float
    {
        return ($principal + $totalInterest) / $termMonths;
    }

    /**
     * Generate loan installments
     */
    public function generateInstallments(Loan $loan): void
    {
        $installments = [];
        $currentDate = Carbon::now(); // Use current date as disbursement date
        $installmentAmount = $loan->installment_amount;
        $principalPerInstallment = $loan->principal_amount / $loan->term_months;
        $interestPerInstallment = ($loan->total_amount - $loan->principal_amount) / $loan->term_months;

        for ($i = 1; $i <= $loan->term_months; $i++) {
            // Calculate due date based on frequency
            $dueDate = $this->calculateDueDate($currentDate, $loan->installment_frequency, $i);

            $installments[] = [
                'loan_id' => $loan->id,
                'installment_number' => $i,
                'due_date' => $dueDate,
                'principal_amount' => round($principalPerInstallment, 2),
                'interest_amount' => round($interestPerInstallment, 2),
                'total_amount' => round($installmentAmount, 2),
                'paid_amount' => 0,
                'outstanding_amount' => round($installmentAmount, 2),
                'penalty_amount' => 0,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        LoanInstallment::insert($installments);
    }

    /**
     * Calculate due date based on installment frequency
     */
    private function calculateDueDate(Carbon $startDate, string $frequency, int $installmentNumber): string
    {
        $dueDate = clone $startDate;

        // Ensure installment number is positive
        $installmentNumber = max(1, $installmentNumber);

        switch ($frequency) {
            case 'weekly':
                $dueDate->addWeeks($installmentNumber);
                break;
            case 'monthly':
                $dueDate->addMonths($installmentNumber);
                break;
            case 'quarterly':
                $dueDate->addMonths($installmentNumber * 3);
                break;
            default:
                // Default to monthly if frequency is not recognized
                $dueDate->addMonths($installmentNumber);
                break;
        }

        return $dueDate->toDateString();
    }

    /**
     * Calculate late payment penalty
     */
    public function calculatePenalty(LoanInstallment $installment, float $penaltyRate): float
    {
        if (!$installment->isOverdue()) {
            return 0;
        }

        $daysOverdue = now()->diffInDays($installment->due_date);
        $dailyPenaltyRate = $penaltyRate / 365 / 100; // Convert annual rate to daily
        $penaltyAmount = $installment->outstanding_amount * $dailyPenaltyRate * $daysOverdue;

        return round($penaltyAmount, 2);
    }

    /**
     * Process loan payment
     */
    public function processPayment(Loan $loan, array $paymentData): array
    {
        $amount = $paymentData['amount'];
        $paymentMethod = $paymentData['payment_method'];
        $paymentType = $paymentData['payment_type'] ?? 'regular';

        $remainingAmount = $amount;
        $allocatedPayments = [];

        // Get unpaid installments in order
        $installments = $loan->installments()
            ->where('status', '!=', 'paid')
            ->orderBy('due_date')
            ->get();

        foreach ($installments as $installment) {
            if ($remainingAmount <= 0) {
                break;
            }

            $penaltyAmount = $this->calculatePenalty($installment, $loan->loanProduct->late_payment_penalty_rate);
            $installment->penalty_amount = $penaltyAmount;
            $installment->save();

            $installmentTotal = $installment->outstanding_amount + $penaltyAmount;
            $paymentToInstallment = min($remainingAmount, $installmentTotal);

            // Calculate principal and interest allocation
            $principalPayment = min($paymentToInstallment, $installment->outstanding_amount);
            $interestPayment = $paymentToInstallment - $principalPayment;

            $allocatedPayments[] = [
                'installment_id' => $installment->id,
                'principal_amount' => $principalPayment,
                'interest_amount' => $interestPayment,
                'penalty_amount' => $penaltyAmount,
                'total_amount' => $paymentToInstallment,
            ];

            // Update installment
            $installment->paid_amount += $paymentToInstallment;
            $installment->outstanding_amount -= $principalPayment;

            if ($installment->outstanding_amount <= 0) {
                $installment->status = 'paid';
                $installment->paid_date = now()->toDateString();
            } else {
                $installment->status = 'partial';
            }

            $installment->save();
            $remainingAmount -= $paymentToInstallment;
        }

        // Update loan totals
        $totalPaid = $loan->paid_amount + $amount;
        $loan->paid_amount = $totalPaid;
        $loan->outstanding_amount = $loan->total_amount - $totalPaid;
        $loan->paid_installments = $loan->installments()->where('status', 'paid')->count();

        // Update loan status
        if ($loan->outstanding_amount <= 0) {
            $loan->status = 'completed';
        } elseif ($loan->isOverdue()) {
            $loan->status = 'defaulted';
        }

        // Update next payment due
        $nextUnpaidInstallment = $loan->installments()
            ->where('status', '!=', 'paid')
            ->orderBy('due_date')
            ->first();

        $loan->next_payment_due = $nextUnpaidInstallment?->due_date;
        $loan->last_payment_date = now()->toDateString();
        $loan->save();

        return [
            'allocated_payments' => $allocatedPayments,
            'remaining_amount' => $remainingAmount,
            'loan_status' => $loan->status,
            'outstanding_amount' => $loan->outstanding_amount,
        ];
    }
}
