<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Consignor;
use App\Models\Branch;

class ConsignorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = Branch::all();

        foreach ($branches as $branch) {
            $consignors = [
                [
                    'name' => 'Toko Sumber Rejeki',
                    'contact_person' => 'Budi Santoso',
                    'phone' => '081234567890',
                    'email' => 'budi@sumberrejeki.com',
                    'address' => 'Jl. Merdeka No. 123, Jakarta',
                    'commission_rate' => 15.0,
                    'payment_terms' => 'weekly',
                    'notes' => 'Supplier makanan dan minuman terpercaya',
                ],
                [
                    'name' => 'CV Mandiri Jaya',
                    'contact_person' => 'Siti Nurhaliza',
                    'phone' => '081234567891',
                    'email' => 'siti@mandirijaya.com',
                    'address' => 'Jl. Sudirman No. 456, Jakarta',
                    'commission_rate' => 12.0,
                    'payment_terms' => 'monthly',
                    'notes' => 'Supplier alat tulis kantor',
                ],
                [
                    'name' => 'PT Elektro Maju',
                    'contact_person' => 'Ahmad Wijaya',
                    'phone' => '081234567892',
                    'email' => 'ahmad@elektromaju.com',
                    'address' => 'Jl. Gatot Subroto No. 789, Jakarta',
                    'commission_rate' => 20.0,
                    'payment_terms' => 'biweekly',
                    'notes' => 'Supplier elektronik dan gadget',
                ],
                [
                    'name' => 'Toko Fashion Trendy',
                    'contact_person' => 'Maya Sari',
                    'phone' => '081234567893',
                    'email' => 'maya@fashiontrendy.com',
                    'address' => 'Jl. Thamrin No. 321, Jakarta',
                    'commission_rate' => 18.0,
                    'payment_terms' => 'weekly',
                    'notes' => 'Supplier pakaian dan aksesoris',
                ],
                [
                    'name' => 'UD Rumah Sejahtera',
                    'contact_person' => 'Rudi Hartono',
                    'phone' => '081234567894',
                    'email' => 'rudi@rumahsejahtera.com',
                    'address' => 'Jl. Kebon Jeruk No. 654, Jakarta',
                    'commission_rate' => 10.0,
                    'payment_terms' => 'monthly',
                    'notes' => 'Supplier kebutuhan rumah tangga',
                ],
            ];

            foreach ($consignors as $consignorData) {
                Consignor::create([
                    'name' => $consignorData['name'],
                    'contact_person' => $consignorData['contact_person'],
                    'phone' => $consignorData['phone'],
                    'email' => $consignorData['email'],
                    'address' => $consignorData['address'],
                    'branch_id' => $branch->id,
                    'commission_rate' => $consignorData['commission_rate'],
                    'payment_terms' => $consignorData['payment_terms'],
                    'notes' => $consignorData['notes'],
                    'is_active' => true,
                ]);
            }
        }
    }
}
