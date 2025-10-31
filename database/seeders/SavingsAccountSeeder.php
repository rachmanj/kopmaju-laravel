<?php

namespace Database\Seeders;

use App\Models\SavingsAccount;
use App\Models\SavingsType;
use App\Models\Member;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class SavingsAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $hoBranch = Branch::where('code', 'HO')->first();
        $utaraBranch = Branch::where('code', 'BR001')->first();
        $selatanBranch = Branch::where('code', 'BR002')->first();

        $regularType = SavingsType::where('code', 'REG')->first();
        $educationType = SavingsType::where('code', 'EDU')->first();
        $pensionType = SavingsType::where('code', 'PEN')->first();
        $mudharabahType = SavingsType::where('code', 'MUD')->first();

        // Get some members to create accounts for
        $members = Member::take(5)->get();

        foreach ($members as $index => $member) {
            // Create regular savings account for each member
            SavingsAccount::firstOrCreate(
                ['member_id' => $member->id, 'savings_type_id' => $regularType->id],
                [
                    'account_number' => SavingsAccount::generateAccountNumber($member->branch->code, $regularType->code),
                    'member_id' => $member->id,
                    'savings_type_id' => $regularType->id,
                    'branch_id' => $member->branch_id,
                    'current_balance' => rand(100000, 2000000),
                    'available_balance' => rand(100000, 2000000),
                    'pending_balance' => 0,
                    'opening_date' => now()->subDays(rand(30, 365)),
                    'last_transaction_date' => now()->subDays(rand(1, 30)),
                    'last_interest_date' => now()->subDays(rand(1, 30)),
                    'status' => 'active',
                    'notes' => 'Akun tabungan reguler',
                ]
            );

            // Create education savings for some members
            if ($index < 3) {
                SavingsAccount::firstOrCreate(
                    ['member_id' => $member->id, 'savings_type_id' => $educationType->id],
                    [
                        'account_number' => SavingsAccount::generateAccountNumber($member->branch->code, $educationType->code),
                        'member_id' => $member->id,
                        'savings_type_id' => $educationType->id,
                        'branch_id' => $member->branch_id,
                        'current_balance' => rand(500000, 5000000),
                        'available_balance' => rand(500000, 5000000),
                        'pending_balance' => 0,
                        'opening_date' => now()->subDays(rand(60, 730)),
                        'last_transaction_date' => now()->subDays(rand(1, 60)),
                        'last_interest_date' => now()->subDays(rand(1, 30)),
                        'status' => 'active',
                        'notes' => 'Akun tabungan pendidikan',
                    ]
                );
            }

            // Create pension savings for some members
            if ($index < 2) {
                SavingsAccount::firstOrCreate(
                    ['member_id' => $member->id, 'savings_type_id' => $pensionType->id],
                    [
                        'account_number' => SavingsAccount::generateAccountNumber($member->branch->code, $pensionType->code),
                        'member_id' => $member->id,
                        'savings_type_id' => $pensionType->id,
                        'branch_id' => $member->branch_id,
                        'current_balance' => rand(1000000, 10000000),
                        'available_balance' => rand(1000000, 10000000),
                        'pending_balance' => 0,
                        'opening_date' => now()->subDays(rand(90, 1095)),
                        'last_transaction_date' => now()->subDays(rand(1, 90)),
                        'last_interest_date' => now()->subDays(rand(1, 30)),
                        'status' => 'active',
                        'notes' => 'Akun tabungan hari tua',
                    ]
                );
            }
        }

        // Create one Mudharabah account
        $mudharabahMember = Member::first();
        SavingsAccount::firstOrCreate(
            ['member_id' => $mudharabahMember->id, 'savings_type_id' => $mudharabahType->id],
            [
                'account_number' => SavingsAccount::generateAccountNumber($mudharabahMember->branch->code, $mudharabahType->code),
                'member_id' => $mudharabahMember->id,
                'savings_type_id' => $mudharabahType->id,
                'branch_id' => $mudharabahMember->branch_id,
                'current_balance' => rand(500000, 3000000),
                'available_balance' => rand(500000, 3000000),
                'pending_balance' => 0,
                'opening_date' => now()->subDays(rand(30, 180)),
                'last_transaction_date' => now()->subDays(rand(1, 15)),
                'last_interest_date' => now()->subDays(rand(1, 30)),
                'status' => 'active',
                'notes' => 'Akun tabungan syariah mudharabah',
            ]
        );
    }
}
