<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $hoBranch = Branch::where('code', 'HO')->first();
        $utaraBranch = Branch::where('code', 'BR001')->first();
        $selatanBranch = Branch::where('code', 'BR002')->first();

        // Sample members for HO branch
        Member::firstOrCreate(
            ['email' => 'ahmad.wijaya@email.com'],
            [
                'member_number' => Member::generateMemberNumber('HO'),
                'name' => 'Ahmad Wijaya',
                'email' => 'ahmad.wijaya@email.com',
                'phone' => '081234567890',
                'address' => 'Jl. Sudirman No. 123, Jakarta Pusat',
                'id_card_number' => '3171012345678901',
                'date_of_birth' => '1985-03-15',
                'gender' => 'male',
                'occupation' => 'Karyawan Swasta',
                'company_name' => 'PT Maju Jaya',
                'monthly_income' => 5000000,
                'branch_id' => $hoBranch->id,
                'join_date' => '2024-01-15',
                'status' => 'active',
                'notes' => 'Anggota aktif dengan riwayat pembayaran yang baik',
                'emergency_contact_name' => 'Siti Wijaya',
                'emergency_contact_phone' => '081234567891',
                'emergency_contact_relationship' => 'Istri',
            ]
        );

        Member::firstOrCreate(
            ['email' => 'siti.nurhaliza@email.com'],
            [
                'member_number' => Member::generateMemberNumber('HO'),
                'name' => 'Siti Nurhaliza',
                'email' => 'siti.nurhaliza@email.com',
                'phone' => '081234567892',
                'address' => 'Jl. Thamrin No. 456, Jakarta Pusat',
                'id_card_number' => '3171012345678902',
                'date_of_birth' => '1990-07-22',
                'gender' => 'female',
                'occupation' => 'Guru',
                'company_name' => 'SD Negeri 01 Jakarta',
                'monthly_income' => 4000000,
                'branch_id' => $hoBranch->id,
                'join_date' => '2024-02-01',
                'status' => 'active',
                'notes' => 'Anggota baru, sangat aktif dalam kegiatan koperasi',
                'emergency_contact_name' => 'Budi Nurhaliza',
                'emergency_contact_phone' => '081234567893',
                'emergency_contact_relationship' => 'Suami',
            ]
        );

        // Sample members for UTARA branch
        Member::firstOrCreate(
            ['email' => 'budi.santoso@email.com'],
            [
                'member_number' => Member::generateMemberNumber('BR001'),
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@email.com',
                'phone' => '081234567894',
                'address' => 'Jl. Kelapa Gading No. 789, Jakarta Utara',
                'id_card_number' => '3171012345678903',
                'date_of_birth' => '1988-11-10',
                'gender' => 'male',
                'occupation' => 'Wiraswasta',
                'company_name' => 'Toko Budi',
                'monthly_income' => 6000000,
                'branch_id' => $utaraBranch->id,
                'join_date' => '2024-01-20',
                'status' => 'active',
                'notes' => 'Pemilik toko kelontong, memiliki beberapa simpanan',
                'emergency_contact_name' => 'Rina Santoso',
                'emergency_contact_phone' => '081234567895',
                'emergency_contact_relationship' => 'Istri',
            ]
        );

        Member::firstOrCreate(
            ['email' => 'rina.dewi@email.com'],
            [
                'member_number' => Member::generateMemberNumber('BR001'),
                'name' => 'Rina Dewi',
                'email' => 'rina.dewi@email.com',
                'phone' => '081234567896',
                'address' => 'Jl. Sunter No. 321, Jakarta Utara',
                'id_card_number' => '3171012345678904',
                'date_of_birth' => '1992-05-18',
                'gender' => 'female',
                'occupation' => 'Perawat',
                'company_name' => 'RS Sunter',
                'monthly_income' => 4500000,
                'branch_id' => $utaraBranch->id,
                'join_date' => '2024-03-10',
                'status' => 'active',
                'notes' => 'Anggota yang rajin menabung',
                'emergency_contact_name' => 'Ahmad Dewi',
                'emergency_contact_phone' => '081234567897',
                'emergency_contact_relationship' => 'Suami',
            ]
        );

        // Sample members for SELATAN branch
        Member::firstOrCreate(
            ['email' => 'eko.prasetyo@email.com'],
            [
                'member_number' => Member::generateMemberNumber('BR002'),
                'name' => 'Eko Prasetyo',
                'email' => 'eko.prasetyo@email.com',
                'phone' => '081234567898',
                'address' => 'Jl. Pondok Indah No. 654, Jakarta Selatan',
                'id_card_number' => '3171012345678905',
                'date_of_birth' => '1987-09-25',
                'gender' => 'male',
                'occupation' => 'Manager',
                'company_name' => 'PT Indah Sejahtera',
                'monthly_income' => 8000000,
                'branch_id' => $selatanBranch->id,
                'join_date' => '2024-01-05',
                'status' => 'active',
                'notes' => 'Anggota VIP dengan simpanan besar',
                'emergency_contact_name' => 'Maya Prasetyo',
                'emergency_contact_phone' => '081234567899',
                'emergency_contact_relationship' => 'Istri',
            ]
        );

        Member::firstOrCreate(
            ['email' => 'maya.sari@email.com'],
            [
                'member_number' => Member::generateMemberNumber('BR002'),
                'name' => 'Maya Sari',
                'email' => 'maya.sari@email.com',
                'phone' => '081234567900',
                'address' => 'Jl. Kebayoran Baru No. 987, Jakarta Selatan',
                'id_card_number' => '3171012345678906',
                'date_of_birth' => '1991-12-03',
                'gender' => 'female',
                'occupation' => 'Akuntan',
                'company_name' => 'Kantor Akuntan Sari',
                'monthly_income' => 5500000,
                'branch_id' => $selatanBranch->id,
                'join_date' => '2024-02-15',
                'status' => 'active',
                'notes' => 'Ahli keuangan, sering memberikan saran investasi',
                'emergency_contact_name' => 'Eko Sari',
                'emergency_contact_phone' => '081234567901',
                'emergency_contact_relationship' => 'Suami',
            ]
        );

        // Add one inactive member for testing
        Member::firstOrCreate(
            ['email' => 'tono.susilo@email.com'],
            [
                'member_number' => Member::generateMemberNumber('HO'),
                'name' => 'Tono Susilo',
                'email' => 'tono.susilo@email.com',
                'phone' => '081234567902',
                'address' => 'Jl. Gatot Subroto No. 147, Jakarta Pusat',
                'id_card_number' => '3171012345678907',
                'date_of_birth' => '1983-08-14',
                'gender' => 'male',
                'occupation' => 'Driver',
                'company_name' => 'PT Transportasi',
                'monthly_income' => 3500000,
                'branch_id' => $hoBranch->id,
                'join_date' => '2023-12-01',
                'status' => 'inactive',
                'notes' => 'Anggota yang tidak aktif, belum melakukan transaksi dalam 6 bulan',
                'emergency_contact_name' => 'Sari Susilo',
                'emergency_contact_phone' => '081234567903',
                'emergency_contact_relationship' => 'Istri',
            ]
        );
    }
}