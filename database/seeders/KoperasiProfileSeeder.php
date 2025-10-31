<?php

namespace Database\Seeders;

use App\Models\KoperasiProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class KoperasiProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first super-admin user
        $superAdmin = User::whereHas('roles', function ($query) {
            $query->where('name', 'super-admin');
        })->first();

        if (!$superAdmin) {
            $this->command->warn('No super-admin user found. Skipping koperasi profile seeding.');
            return;
        }

        // Check if profile already exists
        if (KoperasiProfile::where('is_active', true)->exists()) {
            $this->command->info('Koperasi profile already exists. Skipping seeding.');
            return;
        }

        KoperasiProfile::create([
            'name' => 'Koperasi Maju Jaya',
            'tagline' => 'Bersama Membangun Kesejahteraan',
            'address' => 'Jl. Raya Sudirman No. 123',
            'city' => 'Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'postal_code' => '12190',
            'phone' => '(021) 555-0123',
            'fax' => '(021) 555-0124',
            'email' => 'info@koperasimajujaya.co.id',
            'website' => 'https://www.koperasimajujaya.co.id',
            'registration_number' => 'KOP.001/2024',
            'tax_id' => '01.234.567.8-901.000',
            'legal_entity_type' => 'Koperasi Simpan Pinjam',
            'bank_name' => 'Bank BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Koperasi Maju Jaya',
            'established_date' => '2020-01-15',
            'description' => 'Koperasi yang bergerak di bidang simpan pinjam untuk meningkatkan kesejahteraan anggotanya.',
            'business_hours' => [
                'senin' => ['open' => '08:00', 'close' => '17:00'],
                'selasa' => ['open' => '08:00', 'close' => '17:00'],
                'rabu' => ['open' => '08:00', 'close' => '17:00'],
                'kamis' => ['open' => '08:00', 'close' => '17:00'],
                'jumat' => ['open' => '08:00', 'close' => '17:00'],
                'sabtu' => ['open' => '08:00', 'close' => '12:00'],
                'minggu' => ['open' => '', 'close' => ''], // Closed
            ],
            'is_active' => true,
            'created_by' => $superAdmin->id,
            'updated_by' => $superAdmin->id,
        ]);

        $this->command->info('Koperasi profile seeded successfully.');
    }
}
