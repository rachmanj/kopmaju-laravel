<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Supplier;
use App\Models\Branch;

class SupplierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create suppliers only for the first branch to avoid duplicate codes
        $branch = Branch::first();
        
        if (!$branch) {
            return;
        }

        // Create sample suppliers for the first branch only
        $suppliers = [
            [
                'name' => 'PT Sembako Sejahtera',
                'contact_person' => 'Budi Santoso',
                'email' => 'budi@sembakosejahtera.com',
                'phone' => '081234567890',
                'address' => 'Jl. Raya Sembako No. 123',
                'city' => 'Jakarta',
                'province' => 'DKI Jakarta',
                'postal_code' => '12345',
                'tax_number' => '01.234.567.8-901.000',
                'bank_name' => 'Bank Mandiri',
                'bank_account' => '1234567890',
                'bank_account_holder' => 'PT Sembako Sejahtera',
                'credit_limit' => 50000000,
                'payment_terms_days' => 30,
                'status' => 'active',
                'notes' => 'Supplier sembako utama untuk kebutuhan sehari-hari',
            ],
            [
                'name' => 'CV Bahan Bangunan Maju',
                'contact_person' => 'Sari Indah',
                'email' => 'sari@bahanbangunanmaju.com',
                'phone' => '081234567891',
                'address' => 'Jl. Industri No. 456',
                'city' => 'Bandung',
                'province' => 'Jawa Barat',
                'postal_code' => '40123',
                'tax_number' => '01.234.567.8-902.000',
                'bank_name' => 'Bank BCA',
                'bank_account' => '2345678901',
                'bank_account_holder' => 'CV Bahan Bangunan Maju',
                'credit_limit' => 75000000,
                'payment_terms_days' => 45,
                'status' => 'active',
                'notes' => 'Supplier bahan bangunan dan material konstruksi',
            ],
        ];

        foreach ($suppliers as $supplierData) {
            // Check if supplier already exists
            $existingSupplier = Supplier::where('name', $supplierData['name'])
                ->where('branch_id', $branch->id)
                ->first();

            if (!$existingSupplier) {
                $supplierData['supplier_code'] = Supplier::generateSupplierCode($branch->code);
                $supplierData['branch_id'] = $branch->id;

                Supplier::create($supplierData);
            }
        }
    }
}
