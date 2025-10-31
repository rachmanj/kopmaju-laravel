<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ChartOfAccount;
use App\Models\Branch;

class ChartOfAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if accounts already exist
        $existingAccounts = ChartOfAccount::count();
        if ($existingAccounts > 0) {
            $this->command->info("Chart of Accounts already exists. Skipping...");
            return;
        }

        $this->command->info("Creating shared Chart of Accounts");
        $this->createChartOfAccounts();
    }

    private function createChartOfAccounts(): void
    {
        // 1. ASSETS (AKTIVA) - 1xxx
        $this->createAssetAccounts();

        // 2. LIABILITIES (KEWAJIBAN) - 2xxx
        $this->createLiabilityAccounts();

        // 3. EQUITY (MODAL) - 3xxx
        $this->createEquityAccounts();

        // 4. REVENUE (PENDAPATAN) - 4xxx
        $this->createRevenueAccounts();

        // 5. EXPENSES (BEBAN) - 5xxx
        $this->createExpenseAccounts();

        $this->command->info("Chart of Accounts created successfully");
    }

    private function createAssetAccounts(): void
    {
        // 1.1 CURRENT ASSETS (AKTIVA LANCAR) - 11xx
        $currentAssetAccount = ChartOfAccount::create([
            'account_code' => '1100',
            'account_name' => 'ASET LANCAR',
            'description' => 'Kelompok akun aset lancar',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => null,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 1101 - Kas dan Setara Kas
        ChartOfAccount::create([
            'account_code' => '1101',
            'account_name' => 'Kas dan Setara Kas',
            'description' => 'Kas dan setara kas koperasi',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1101.01',
            'account_name' => 'Kas di Tangan',
            'description' => 'Kas yang tersimpan di kantor',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1101.02',
            'account_name' => 'Kas di Bank',
            'description' => 'Saldo rekening bank',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1101.03',
            'account_name' => 'Kas Kecil',
            'description' => 'Kas kecil untuk operasional harian',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 1102 - Investasi Jangka Pendek
        ChartOfAccount::create([
            'account_code' => '1102',
            'account_name' => 'Investasi Jangka Pendek',
            'description' => 'Investasi jangka pendek koperasi',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 1103 - Piutang Usaha
        ChartOfAccount::create([
            'account_code' => '1103',
            'account_name' => 'Piutang Usaha',
            'description' => 'Piutang dari operasional usaha',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1103.01',
            'account_name' => 'Piutang Anggota',
            'description' => 'Piutang dari anggota koperasi',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1103.02',
            'account_name' => 'Piutang Pinjaman',
            'description' => 'Piutang pinjaman yang diberikan',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1103.03',
            'account_name' => 'Piutang Konsinyasi',
            'description' => 'Piutang dari konsinyasi',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 1105 - Persediaan
        $inventoryAccount = ChartOfAccount::create([
            'account_code' => '1105',
            'account_name' => 'Persediaan',
            'description' => 'Persediaan barang koperasi',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $currentAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1105.01',
            'account_name' => 'Persediaan Sembako',
            'description' => 'Persediaan sembako dan kebutuhan pokok',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $inventoryAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1105.02',
            'account_name' => 'Persediaan Makanan & Minuman',
            'description' => 'Persediaan makanan dan minuman',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $inventoryAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1105.03',
            'account_name' => 'Persediaan Barang Dagangan Lainnya',
            'description' => 'Persediaan barang dagangan lainnya',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $inventoryAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1105.04',
            'account_name' => 'Persediaan ATK',
            'description' => 'Persediaan alat tulis kantor',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $inventoryAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1105.09',
            'account_name' => 'Persediaan Lainnya',
            'description' => 'Persediaan lainnya',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $inventoryAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 1.2 INVESTMENTS (INVESTASI) - 12xx
        $investmentAccount = ChartOfAccount::create([
            'account_code' => '1200',
            'account_name' => 'INVESTASI',
            'description' => 'Kelompok akun investasi',
            'account_type' => 'asset',
            'account_subtype' => 'current_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => null,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 1.3 FIXED ASSETS (AKTIVA TETAP) - 13xx
        $fixedAssetAccount = ChartOfAccount::create([
            'account_code' => '1300',
            'account_name' => 'ASET TETAP',
            'description' => 'Kelompok akun aset tetap',
            'account_type' => 'asset',
            'account_subtype' => 'fixed_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => null,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1301',
            'account_name' => 'Tanah',
            'description' => 'Nilai tanah yang dimiliki',
            'account_type' => 'asset',
            'account_subtype' => 'fixed_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $fixedAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1302',
            'account_name' => 'Bangunan',
            'description' => 'Nilai bangunan yang dimiliki',
            'account_type' => 'asset',
            'account_subtype' => 'fixed_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $fixedAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1303',
            'account_name' => 'Kendaraan',
            'description' => 'Nilai kendaraan yang dimiliki',
            'account_type' => 'asset',
            'account_subtype' => 'fixed_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $fixedAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '1304',
            'account_name' => 'Peralatan Kantor',
            'description' => 'Nilai peralatan kantor',
            'account_type' => 'asset',
            'account_subtype' => 'fixed_asset',
            'normal_balance' => 'debit',
            'parent_account_id' => $fixedAssetAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);
    }

    private function createLiabilityAccounts(): void
    {
        // 2.1 CURRENT LIABILITIES (KEWAJIBAN JANGKA PENDEK) - 21xx
        $currentLiabilityAccount = ChartOfAccount::create([
            'account_code' => '2100',
            'account_name' => 'KEWAJIBAN LANCAR',
            'description' => 'Kelompok akun kewajiban lancar',
            'account_type' => 'liability',
            'account_subtype' => 'current_liability',
            'normal_balance' => 'credit',
            'parent_account_id' => null,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 2103 - Simpanan Anggota
        ChartOfAccount::create([
            'account_code' => '2103',
            'account_name' => 'Simpanan Anggota',
            'description' => 'Simpanan dari anggota koperasi',
            'account_type' => 'liability',
            'account_subtype' => 'current_liability',
            'normal_balance' => 'credit',
            'parent_account_id' => $currentLiabilityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '2103.01',
            'account_name' => 'Simpanan Pokok',
            'description' => 'Simpanan pokok anggota',
            'account_type' => 'liability',
            'account_subtype' => 'current_liability',
            'normal_balance' => 'credit',
            'parent_account_id' => $currentLiabilityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '2103.02',
            'account_name' => 'Simpanan Wajib',
            'description' => 'Simpanan wajib anggota',
            'account_type' => 'liability',
            'account_subtype' => 'current_liability',
            'normal_balance' => 'credit',
            'parent_account_id' => $currentLiabilityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '2103.03',
            'account_name' => 'Simpanan Sukarela',
            'description' => 'Simpanan sukarela anggota',
            'account_type' => 'liability',
            'account_subtype' => 'current_liability',
            'normal_balance' => 'credit',
            'parent_account_id' => $currentLiabilityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 2101 - Hutang Usaha
        ChartOfAccount::create([
            'account_code' => '2101',
            'account_name' => 'Hutang Usaha',
            'description' => 'Hutang kepada supplier',
            'account_type' => 'liability',
            'account_subtype' => 'current_liability',
            'normal_balance' => 'credit',
            'parent_account_id' => $currentLiabilityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 2104 - Hutang Pajak
        ChartOfAccount::create([
            'account_code' => '2104',
            'account_name' => 'Hutang Pajak',
            'description' => 'Hutang pajak yang belum dibayar',
            'account_type' => 'liability',
            'account_subtype' => 'current_liability',
            'normal_balance' => 'credit',
            'parent_account_id' => $currentLiabilityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);
    }

    private function createEquityAccounts(): void
    {
        // 3. EQUITY (MODAL) - 3xxx
        $equityAccount = ChartOfAccount::create([
            'account_code' => '3000',
            'account_name' => 'MODAL',
            'description' => 'Kelompok akun modal koperasi',
            'account_type' => 'equity',
            'account_subtype' => 'member_equity',
            'normal_balance' => 'credit',
            'parent_account_id' => null,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '3001',
            'account_name' => 'Modal Koperasi',
            'description' => 'Modal dasar koperasi',
            'account_type' => 'equity',
            'account_subtype' => 'member_equity',
            'normal_balance' => 'credit',
            'parent_account_id' => $equityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '3002',
            'account_name' => 'Cadangan',
            'description' => 'Cadangan koperasi',
            'account_type' => 'equity',
            'account_subtype' => 'member_equity',
            'normal_balance' => 'credit',
            'parent_account_id' => $equityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '3003',
            'account_name' => 'Sisa Hasil Usaha (SHU)',
            'description' => 'Sisa hasil usaha koperasi',
            'account_type' => 'equity',
            'account_subtype' => 'retained_earnings',
            'normal_balance' => 'credit',
            'parent_account_id' => $equityAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);
    }

    private function createRevenueAccounts(): void
    {
        // 4. REVENUE (PENDAPATAN) - 4xxx
        $revenueAccount = ChartOfAccount::create([
            'account_code' => '4000',
            'account_name' => 'PENDAPATAN',
            'description' => 'Kelompok akun pendapatan',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => null,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 4101 - Pendapatan Usaha
        ChartOfAccount::create([
            'account_code' => '4101',
            'account_name' => 'Pendapatan Usaha',
            'description' => 'Pendapatan dari operasional usaha',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // Sales Revenue accounts
        ChartOfAccount::create([
            'account_code' => '4101.01',
            'account_name' => 'Pendapatan Penjualan Sembako',
            'description' => 'Pendapatan dari penjualan sembako',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '4101.02',
            'account_name' => 'Pendapatan Penjualan Makanan & Minuman',
            'description' => 'Pendapatan dari penjualan makanan & minuman',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '4101.03',
            'account_name' => 'Pendapatan Penjualan Barang Dagangan Lainnya',
            'description' => 'Pendapatan dari penjualan barang dagangan lainnya',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '4101.04',
            'account_name' => 'Pendapatan Penjualan ATK',
            'description' => 'Pendapatan dari penjualan ATK',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 4102 - Pendapatan Keuangan
        ChartOfAccount::create([
            'account_code' => '4102',
            'account_name' => 'Pendapatan Keuangan',
            'description' => 'Pendapatan dari kegiatan keuangan',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '4102.01',
            'account_name' => 'Pendapatan Bunga',
            'description' => 'Pendapatan bunga dari pinjaman',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '4102.02',
            'account_name' => 'Pendapatan Komisi',
            'description' => 'Pendapatan komisi konsinyasi',
            'account_type' => 'revenue',
            'account_subtype' => 'operating_revenue',
            'normal_balance' => 'credit',
            'parent_account_id' => $revenueAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);
    }

    private function createExpenseAccounts(): void
    {
        // 5. EXPENSES (BEBAN) - 5xxx
        $expenseAccount = ChartOfAccount::create([
            'account_code' => '5000',
            'account_name' => 'BEBAN',
            'description' => 'Kelompok akun beban',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => null,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 5101 - Harga Pokok Penjualan
        ChartOfAccount::create([
            'account_code' => '5101',
            'account_name' => 'Harga Pokok Penjualan',
            'description' => 'Biaya barang yang dijual',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // COGS accounts
        ChartOfAccount::create([
            'account_code' => '5101.01',
            'account_name' => 'HPP Sembako',
            'description' => 'Harga pokok penjualan sembako',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '5101.02',
            'account_name' => 'HPP Makanan & Minuman',
            'description' => 'Harga pokok penjualan makanan & minuman',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '5101.03',
            'account_name' => 'HPP Barang Dagangan Lainnya',
            'description' => 'Harga pokok penjualan barang dagangan lainnya',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        ChartOfAccount::create([
            'account_code' => '5101.04',
            'account_name' => 'HPP ATK',
            'description' => 'Harga pokok penjualan ATK',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 5201 - Beban Gaji & Tunjangan
        ChartOfAccount::create([
            'account_code' => '5201',
            'account_name' => 'Beban Gaji & Tunjangan',
            'description' => 'Beban gaji dan tunjangan karyawan',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 5202 - Beban Operasional
        ChartOfAccount::create([
            'account_code' => '5202',
            'account_name' => 'Beban Operasional',
            'description' => 'Beban operasional koperasi',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);

        // 5301 - Beban Bunga
        ChartOfAccount::create([
            'account_code' => '5301',
            'account_name' => 'Beban Bunga',
            'description' => 'Beban bunga pinjaman',
            'account_type' => 'expense',
            'account_subtype' => 'operating_expense',
            'normal_balance' => 'debit',
            'parent_account_id' => $expenseAccount->id,
            'is_active' => true,
            'is_system_account' => true,
        ]);
    }
}
