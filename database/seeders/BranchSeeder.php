<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = [
            [
                'code' => 'HO',
                'name' => 'Kantor Pusat',
                'address' => 'Jl. Raya Pusat No. 1, Jakarta',
                'phone' => '021-12345678',
                'email' => 'pusat@koperasi-maju.com',
                'manager_name' => 'Manager Pusat',
                'is_active' => true,
                'settings' => [
                    'timezone' => 'Asia/Singapore',
                    'currency' => 'IDR',
                    'language' => 'id'
                ]
            ],
            [
                'code' => 'BR001',
                'name' => 'Cabang Utara',
                'address' => 'Jl. Utara No. 10, Jakarta Utara',
                'phone' => '021-87654321',
                'email' => 'utara@koperasi-maju.com',
                'manager_name' => 'Manager Utara',
                'is_active' => true,
                'settings' => [
                    'timezone' => 'Asia/Singapore',
                    'currency' => 'IDR',
                    'language' => 'id'
                ]
            ],
            [
                'code' => 'BR002',
                'name' => 'Cabang Selatan',
                'address' => 'Jl. Selatan No. 20, Jakarta Selatan',
                'phone' => '021-11223344',
                'email' => 'selatan@koperasi-maju.com',
                'manager_name' => 'Manager Selatan',
                'is_active' => true,
                'settings' => [
                    'timezone' => 'Asia/Singapore',
                    'currency' => 'IDR',
                    'language' => 'id'
                ]
            ]
        ];

        foreach ($branches as $branch) {
            Branch::create($branch);
        }
    }
}
