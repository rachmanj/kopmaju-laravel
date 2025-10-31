<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = Branch::all();
        $timestamp = time();

        foreach ($branches as $branch) {
            $categories = ProductCategory::where('branch_id', $branch->id)->get();

            foreach ($categories as $category) {
                // Create 2-3 products per category
                for ($i = 1; $i <= 3; $i++) {
                    Product::create([
                        'name' => $category->name . ' ' . $i,
                        'sku' => $category->code . $i . '-' . $branch->code . '-' . $timestamp . $i,
                        'barcode' => '1234567890' . $timestamp . $i . $branch->id . $category->id,
                        'category_id' => $category->id,
                        'branch_id' => $branch->id,
                        'description' => 'Deskripsi untuk ' . $category->name . ' ' . $i,
                        'purchase_price' => rand(10000, 100000),
                        'sale_price' => rand(15000, 150000),
                        'current_stock' => rand(0, 100),
                        'min_stock_alert' => rand(5, 20),
                        'unit' => 'buah',
                        'supplier' => 'Supplier ' . $i,
                        'expiry_date' => now()->addMonths(rand(1, 12)),
                        'notes' => 'Catatan untuk produk ' . $i,
                        'is_active' => true,
                    ]);
                }
            }
        }
    }
}
