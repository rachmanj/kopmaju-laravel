<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Sale;
use App\Models\SalesItem;
use App\Models\Product;
use App\Models\Member;
use App\Models\User;
use App\Models\Branch;
use Carbon\Carbon;

class SaleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branches = Branch::all();

        foreach ($branches as $branch) {
            $products = Product::where('branch_id', $branch->id)->take(10)->get();
            $members = Member::where('branch_id', $branch->id)->take(5)->get();
            $users = User::where('branch_id', $branch->id)->take(3)->get();

            if ($products->isEmpty() || $users->isEmpty()) {
                continue;
            }

            // Create 10-15 sales per branch
            for ($i = 0; $i < 12; $i++) {
                $saleDate = Carbon::now()->subDays(rand(1, 30))->setTime(rand(8, 18), rand(0, 59));
                $user = $users->random();
                $member = $members->random();

                // Generate unique sale number
                $timestamp = time();
                $saleNumber = $branch->code . 'SALE' . Carbon::now()->format('Ymd') . str_pad($i + 1, 4, '0', STR_PAD_LEFT) . $timestamp;

                // Select random products for this sale
                $selectedProducts = $products->random(rand(1, 5));
                $subtotal = 0;
                $items = [];

                foreach ($selectedProducts as $product) {
                    $quantity = rand(1, 3);
                    $unitPrice = $product->sale_price;
                    $discountAmount = rand(0, 1) ? rand(1000, 5000) : 0; // Random discount
                    $totalPrice = ($unitPrice * $quantity) - $discountAmount;

                    $subtotal += $totalPrice;

                    $items[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_sku' => $product->sku,
                        'unit_price' => $unitPrice,
                        'quantity' => $quantity,
                        'discount_amount' => $discountAmount,
                        'total_price' => $totalPrice,
                    ];
                }

                $discountAmount = rand(0, 1) ? rand(5000, 15000) : 0; // Overall discount
                $taxAmount = $subtotal * 0.1; // 10% tax
                $totalAmount = $subtotal - $discountAmount + $taxAmount;
                $amountPaid = $totalAmount + rand(0, 5000); // Sometimes with change
                $changeAmount = max(0, $amountPaid - $totalAmount);

                $paymentMethods = ['cash', 'card', 'transfer'];
                $paymentMethod = $paymentMethods[array_rand($paymentMethods)];

                // Create sale
                $sale = Sale::create([
                    'sale_number' => $saleNumber,
                    'member_id' => rand(0, 1) ? $member->id : null, // Sometimes no member
                    'branch_id' => $branch->id,
                    'user_id' => $user->id,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'tax_amount' => $taxAmount,
                    'total_amount' => $totalAmount,
                    'amount_paid' => $amountPaid,
                    'change_amount' => $changeAmount,
                    'payment_method' => $paymentMethod,
                    'status' => 'completed',
                    'notes' => 'Sample sale data ' . ($i + 1),
                    'sale_date' => $saleDate,
                ]);

                // Create sales items
                foreach ($items as $item) {
                    SalesItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $item['product_id'],
                        'product_name' => $item['product_name'],
                        'product_sku' => $item['product_sku'],
                        'unit_price' => $item['unit_price'],
                        'quantity' => $item['quantity'],
                        'discount_amount' => $item['discount_amount'],
                        'total_price' => $item['total_price'],
                    ]);
                }
            }
        }
    }
}
