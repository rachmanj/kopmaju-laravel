<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\LoanProduct;

class LoanProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $loanProducts = [
            [
                'name' => 'Pinjaman Reguler',
                'code' => 'REG',
                'description' => 'Pinjaman reguler untuk keperluan umum anggota',
                'type' => 'regular',
                'min_amount' => 1000000,
                'max_amount' => 10000000,
                'interest_rate' => 12.0,
                'interest_type' => 'flat_rate',
                'min_term_months' => 6,
                'max_term_months' => 24,
                'installment_frequency' => 'monthly',
                'processing_fee_rate' => 1.0,
                'late_payment_penalty_rate' => 0.5,
                'requires_guarantor' => true,
                'requires_collateral' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Pinjaman Produktif',
                'code' => 'PROD',
                'description' => 'Pinjaman untuk kegiatan produktif dan usaha',
                'type' => 'productive',
                'min_amount' => 5000000,
                'max_amount' => 50000000,
                'interest_rate' => 10.0,
                'interest_type' => 'declining_balance',
                'min_term_months' => 12,
                'max_term_months' => 60,
                'installment_frequency' => 'monthly',
                'processing_fee_rate' => 2.0,
                'late_payment_penalty_rate' => 0.5,
                'requires_guarantor' => true,
                'requires_collateral' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Pinjaman Darurat',
                'code' => 'EMRG',
                'description' => 'Pinjaman cepat untuk keperluan darurat',
                'type' => 'emergency',
                'min_amount' => 500000,
                'max_amount' => 5000000,
                'interest_rate' => 15.0,
                'interest_type' => 'flat_rate',
                'min_term_months' => 3,
                'max_term_months' => 12,
                'installment_frequency' => 'monthly',
                'processing_fee_rate' => 0.5,
                'late_payment_penalty_rate' => 1.0,
                'requires_guarantor' => false,
                'requires_collateral' => false,
                'is_active' => true,
            ],
        ];

        foreach ($loanProducts as $product) {
            LoanProduct::create($product);
        }
    }
}
