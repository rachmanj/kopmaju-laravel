<?php

namespace Database\Seeders;

use App\Models\SavingsType;
use Illuminate\Database\Seeder;

class SavingsTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tabungan Reguler
        SavingsType::firstOrCreate(
            ['code' => 'REG'],
            [
                'name' => 'Tabungan Reguler',
                'code' => 'REG',
                'description' => 'Tabungan reguler dengan bunga harian dan dapat ditarik kapan saja',
                'minimum_balance' => 10000,
                'interest_rate' => 0.5, // 0.5% per tahun
                'interest_calculation' => 'daily',
                'minimum_deposit' => 10000,
                'maximum_deposit' => null,
                'minimum_withdrawal' => 10000,
                'maximum_withdrawal' => null,
                'withdrawal_limit_per_day' => 5000000,
                'withdrawal_limit_per_month' => null,
                'requires_approval' => false,
                'allows_partial_withdrawal' => true,
                'is_active' => true,
            ]
        );

        // Tabungan Berjangka
        SavingsType::firstOrCreate(
            ['code' => 'TD'],
            [
                'name' => 'Tabungan Berjangka',
                'code' => 'TD',
                'description' => 'Tabungan berjangka dengan bunga lebih tinggi, tidak dapat ditarik sebelum jatuh tempo',
                'minimum_balance' => 100000,
                'interest_rate' => 6.0, // 6% per tahun
                'interest_calculation' => 'monthly',
                'minimum_deposit' => 100000,
                'maximum_deposit' => null,
                'minimum_withdrawal' => 0,
                'maximum_withdrawal' => 0,
                'withdrawal_limit_per_day' => 0,
                'withdrawal_limit_per_month' => 0,
                'requires_approval' => true,
                'allows_partial_withdrawal' => false,
                'is_active' => true,
            ]
        );

        // Tabungan Pendidikan
        SavingsType::firstOrCreate(
            ['code' => 'EDU'],
            [
                'name' => 'Tabungan Pendidikan',
                'code' => 'EDU',
                'description' => 'Tabungan khusus untuk pendidikan dengan bunga khusus',
                'minimum_balance' => 50000,
                'interest_rate' => 3.0, // 3% per tahun
                'interest_calculation' => 'monthly',
                'minimum_deposit' => 50000,
                'maximum_deposit' => null,
                'minimum_withdrawal' => 50000,
                'maximum_withdrawal' => null,
                'withdrawal_limit_per_day' => 2000000,
                'withdrawal_limit_per_month' => 5000000,
                'requires_approval' => false,
                'allows_partial_withdrawal' => true,
                'is_active' => true,
            ]
        );

        // Tabungan Hari Tua
        SavingsType::firstOrCreate(
            ['code' => 'PEN'],
            [
                'name' => 'Tabungan Hari Tua',
                'code' => 'PEN',
                'description' => 'Tabungan untuk persiapan pensiun dengan insentif khusus',
                'minimum_balance' => 100000,
                'interest_rate' => 4.5, // 4.5% per tahun
                'interest_calculation' => 'monthly',
                'minimum_deposit' => 100000,
                'maximum_deposit' => null,
                'minimum_withdrawal' => 100000,
                'maximum_withdrawal' => null,
                'withdrawal_limit_per_day' => 1000000,
                'withdrawal_limit_per_month' => 3000000,
                'requires_approval' => false,
                'allows_partial_withdrawal' => true,
                'is_active' => true,
            ]
        );

        // Tabungan Mudharabah
        SavingsType::firstOrCreate(
            ['code' => 'MUD'],
            [
                'name' => 'Tabungan Mudharabah',
                'code' => 'MUD',
                'description' => 'Tabungan syariah dengan sistem bagi hasil',
                'minimum_balance' => 25000,
                'interest_rate' => 2.0, // 2% per tahun (bagi hasil)
                'interest_calculation' => 'monthly',
                'minimum_deposit' => 25000,
                'maximum_deposit' => null,
                'minimum_withdrawal' => 25000,
                'maximum_withdrawal' => null,
                'withdrawal_limit_per_day' => 3000000,
                'withdrawal_limit_per_month' => null,
                'requires_approval' => false,
                'allows_partial_withdrawal' => true,
                'is_active' => true,
            ]
        );
    }
}
