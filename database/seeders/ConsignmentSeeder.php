<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Consignment;
use App\Models\Consignor;
use App\Models\Product;
use App\Models\Branch;
use Carbon\Carbon;

class ConsignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = Branch::all();

        foreach ($branches as $branch) {
            $consignors = Consignor::where('branch_id', $branch->id)->get();
            $products = Product::where('branch_id', $branch->id)->take(10)->get();

            if ($consignors->isEmpty() || $products->isEmpty()) {
                continue;
            }

            // Create 3-5 consignments per branch
            for ($i = 0; $i < 4; $i++) {
                $consignor = $consignors->random();
                $consignmentDate = Carbon::now()->subDays(rand(1, 30));
                $expectedReturnDate = $consignmentDate->copy()->addDays(rand(30, 90));

                $consignment = Consignment::create([
                    'consignment_number' => $this->generateConsignmentNumber($branch->code, $consignmentDate, $i),
                    'consignor_id' => $consignor->id,
                    'branch_id' => $branch->id,
                    'consignment_date' => $consignmentDate->toDateString(),
                    'expected_return_date' => $expectedReturnDate->toDateString(),
                    'status' => $this->getRandomStatus(),
                    'total_items' => rand(5, 20),
                    'total_value' => rand(500000, 2000000),
                    'commission_rate' => $consignor->commission_rate,
                    'notes' => 'Consignment sample data ' . ($i + 1),
                    'created_by' => 1, // Use first user as creator
                ]);

                // Create consignment items
                $selectedProducts = $products->random(rand(3, 8));
                $totalValue = 0;

                foreach ($selectedProducts as $product) {
                    $quantity = rand(1, 10);
                    $unitPrice = $product->sale_price;
                    $totalPrice = $quantity * $unitPrice;
                    $totalValue += $totalPrice;

                    $consignment->items()->create([
                        'product_name' => $product->name,
                        'description' => $product->description,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_value' => $totalPrice,
                        'remaining_quantity' => $quantity - rand(0, $quantity),
                        'status' => 'available',
                    ]);
                }

                // Update total value
                $consignment->update(['total_value' => $totalValue]);
            }
        }
    }

    private function generateConsignmentNumber(string $branchCode, Carbon $date, int $index): string
    {
        $timestamp = time();
        return $branchCode . 'CONS' . $date->format('Ym') . str_pad($index + 1, 4, '0', STR_PAD_LEFT) . $timestamp;
    }

    private function getRandomStatus(): string
    {
        $statuses = ['active', 'completed', 'returned'];
        return $statuses[array_rand($statuses)];
    }
}
