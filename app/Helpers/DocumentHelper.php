<?php

namespace App\Helpers;

use App\Models\KoperasiProfile;
use Illuminate\Support\Facades\Storage;

class DocumentHelper
{
    /**
     * Get koperasi header information for documents.
     */
    public static function getKoperasiHeader(): array
    {
        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile) {
            return [
                'name' => 'Koperasi',
                'tagline' => '',
                'address' => '',
                'contact' => '',
                'logo_url' => null,
            ];
        }

        $contactInfo = array_filter([
            $profile->phone,
            $profile->fax,
            $profile->email,
            $profile->website,
        ]);

        return [
            'name' => $profile->name,
            'tagline' => $profile->tagline,
            'address' => $profile->formatted_address,
            'contact' => implode(' | ', $contactInfo),
            'logo_url' => $profile->logo_url,
            'registration_number' => $profile->registration_number,
            'tax_id' => $profile->tax_id,
            'legal_entity_type' => $profile->legal_entity_type,
        ];
    }

    /**
     * Get koperasi footer information for documents.
     */
    public static function getKoperasiFooter(): array
    {
        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile) {
            return [
                'business_hours' => '',
                'bank_info' => '',
            ];
        }

        $bankInfo = '';
        if ($profile->bank_name && $profile->bank_account_number) {
            $bankInfo = "Bank: {$profile->bank_name} - {$profile->bank_account_number} a.n. {$profile->bank_account_name}";
        }

        return [
            'business_hours' => $profile->formatted_business_hours,
            'bank_info' => $bankInfo,
            'established_date' => $profile->established_date ? $profile->established_date->format('d F Y') : '',
            'description' => $profile->description,
        ];
    }

    /**
     * Get complete koperasi profile for documents.
     */
    public static function getKoperasiProfile(): array
    {
        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile) {
            return [
                'name' => 'Koperasi',
                'tagline' => '',
                'address' => '',
                'phone' => '',
                'fax' => '',
                'email' => '',
                'website' => '',
                'registration_number' => '',
                'tax_id' => '',
                'legal_entity_type' => '',
                'bank_name' => '',
                'bank_account_number' => '',
                'bank_account_name' => '',
                'logo_url' => null,
                'business_hours' => '',
                'established_date' => '',
                'description' => '',
            ];
        }

        return [
            'name' => $profile->name,
            'tagline' => $profile->tagline,
            'address' => $profile->formatted_address,
            'phone' => $profile->phone,
            'fax' => $profile->fax,
            'email' => $profile->email,
            'website' => $profile->website,
            'registration_number' => $profile->registration_number,
            'tax_id' => $profile->tax_id,
            'legal_entity_type' => $profile->legal_entity_type,
            'bank_name' => $profile->bank_name,
            'bank_account_number' => $profile->bank_account_number,
            'bank_account_name' => $profile->bank_account_name,
            'logo_url' => $profile->logo_url,
            'business_hours' => $profile->formatted_business_hours,
            'established_date' => $profile->established_date ? $profile->established_date->format('d F Y') : '',
            'description' => $profile->description,
        ];
    }

    /**
     * Get logo path for documents.
     */
    public static function getLogoPath(): ?string
    {
        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile || !$profile->logo_path) {
            return null;
        }

        return Storage::disk('public')->path($profile->logo_path);
    }

    /**
     * Generate document title with koperasi name.
     */
    public static function getDocumentTitle(string $documentType): string
    {
        $profile = KoperasiProfile::getActiveProfile();
        $koperasiName = $profile ? $profile->name : 'Koperasi';

        return "{$documentType} - {$koperasiName}";
    }

    /**
     * Format currency for documents.
     */
    public static function formatCurrency(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Format date for documents.
     */
    public static function formatDate(\DateTime $date): string
    {
        return $date->format('d F Y');
    }

    /**
     * Format date time for documents.
     */
    public static function formatDateTime(\DateTime $dateTime): string
    {
        return $dateTime->format('d F Y H:i');
    }
}
