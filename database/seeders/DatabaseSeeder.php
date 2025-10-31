<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            BranchSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            MemberSeeder::class,
            SavingsTypeSeeder::class,
            SavingsAccountSeeder::class,
            LoanProductSeeder::class,
            ProductCategorySeeder::class,
            ProductSeeder::class,
            ConsignorSeeder::class,
            ConsignmentSeeder::class,
            SaleSeeder::class,
            SupplierSeeder::class,
            ChartOfAccountSeeder::class,
        ]);
    }
}
