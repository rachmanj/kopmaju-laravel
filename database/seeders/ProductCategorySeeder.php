<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = Branch::all();

        foreach ($branches as $branch) {
            $categories = [
                [
                    'name' => 'Makanan & Minuman',
                    'code' => 'FOOD',
                    'description' => 'Kategori untuk produk makanan dan minuman',
                ],
                [
                    'name' => 'ATK (Alat Tulis Kantor)',
                    'code' => 'ATK',
                    'description' => 'Kategori untuk alat tulis kantor dan perlengkapan kantor',
                ],
                [
                    'name' => 'Elektronik',
                    'code' => 'ELECTRONIC',
                    'description' => 'Kategori untuk produk elektronik dan gadget',
                ],
                [
                    'name' => 'Pakaian',
                    'code' => 'CLOTHING',
                    'description' => 'Kategori untuk pakaian dan aksesoris',
                ],
                [
                    'name' => 'Kesehatan & Kecantikan',
                    'code' => 'HEALTH',
                    'description' => 'Kategori untuk produk kesehatan dan kecantikan',
                ],
                [
                    'name' => 'Rumah Tangga',
                    'code' => 'HOUSEHOLD',
                    'description' => 'Kategori untuk perlengkapan rumah tangga',
                ],
                [
                    'name' => 'Olahraga & Rekreasi',
                    'code' => 'SPORTS',
                    'description' => 'Kategori untuk produk olahraga dan rekreasi',
                ],
                [
                    'name' => 'Lainnya',
                    'code' => 'OTHER',
                    'description' => 'Kategori untuk produk lainnya',
                ],
            ];

            foreach ($categories as $categoryData) {
                ProductCategory::create([
                    'name' => $categoryData['name'],
                    'code' => $categoryData['code'],
                    'description' => $categoryData['description'],
                    'branch_id' => $branch->id,
                    'is_active' => true,
                ]);
            }
        }
    }
}
