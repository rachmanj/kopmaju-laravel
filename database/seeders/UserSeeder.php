<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the head office branch
        $headOffice = Branch::where('code', 'HO')->first();
        $northBranch = Branch::where('code', 'BR001')->first();
        $southBranch = Branch::where('code', 'BR002')->first();

        // Create Super Admin
        $superAdmin = User::create([
            'name' => 'Super Administrator',
            'email' => 'superadmin@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $headOffice->id,
            'is_active' => true,
        ]);
        $superAdmin->assignRole('super-admin');

        // Create Branch Managers
        $managerNorth = User::create([
            'name' => 'Manager Cabang Utara',
            'email' => 'manager.utara@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $northBranch->id,
            'is_active' => true,
        ]);
        $managerNorth->assignRole('branch-manager');

        $managerSouth = User::create([
            'name' => 'Manager Cabang Selatan',
            'email' => 'manager.selatan@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $southBranch->id,
            'is_active' => true,
        ]);
        $managerSouth->assignRole('branch-manager');

        // Create Cashiers
        $cashierNorth = User::create([
            'name' => 'Kasir Cabang Utara',
            'email' => 'kasir.utara@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $northBranch->id,
            'is_active' => true,
        ]);
        $cashierNorth->assignRole('cashier');

        $cashierSouth = User::create([
            'name' => 'Kasir Cabang Selatan',
            'email' => 'kasir.selatan@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $southBranch->id,
            'is_active' => true,
        ]);
        $cashierSouth->assignRole('cashier');

        // Create Loan Officers
        $loanOfficerNorth = User::create([
            'name' => 'Petugas Kredit Cabang Utara',
            'email' => 'kredit.utara@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $northBranch->id,
            'is_active' => true,
        ]);
        $loanOfficerNorth->assignRole('loan-officer');

        $loanOfficerSouth = User::create([
            'name' => 'Petugas Kredit Cabang Selatan',
            'email' => 'kredit.selatan@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $southBranch->id,
            'is_active' => true,
        ]);
        $loanOfficerSouth->assignRole('loan-officer');

        // Create Finance Admin
        $financeAdmin = User::create([
            'name' => 'Admin Keuangan',
            'email' => 'keuangan@koperasi-maju.com',
            'password' => Hash::make('password'),
            'branch_id' => $headOffice->id,
            'is_active' => true,
        ]);
        $financeAdmin->assignRole('finance-admin');
    }
}
