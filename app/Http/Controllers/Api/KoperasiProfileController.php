<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KoperasiProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class KoperasiProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('role:super-admin|branch-manager');
    }

    /**
     * Get the active koperasi profile.
     */
    public function index()
    {
        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile) {
            return response()->json([
                'message' => 'No koperasi profile found. Please create one.',
                'profile' => null
            ], 404);
        }

        return response()->json([
            'profile' => $profile->load(['creator', 'updater'])
        ]);
    }

    /**
     * Create or update the koperasi profile.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'address' => 'required|string',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'postal_code' => 'required|string|max:10',
            'phone' => 'nullable|string|max:20',
            'fax' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'registration_number' => 'nullable|string|max:100',
            'tax_id' => 'nullable|string|max:50',
            'legal_entity_type' => 'nullable|string|max:100',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_name' => 'nullable|string|max:255',
            'established_date' => 'nullable|date',
            'description' => 'nullable|string',
            'business_hours' => 'nullable|array',
            'business_hours.*.open' => 'nullable|string',
            'business_hours.*.close' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::beginTransaction();
        try {
            // Deactivate any existing active profile
            KoperasiProfile::where('is_active', true)->update(['is_active' => false]);

            // Create or update the profile
            $profileData = $request->all();
            $profileData['created_by'] = auth()->id();
            $profileData['updated_by'] = auth()->id();
            $profileData['is_active'] = true;

            // Check if there's an existing profile to update
            $existingProfile = KoperasiProfile::latest()->first();

            if ($existingProfile) {
                $profile = $existingProfile;
                $profile->update($profileData);
            } else {
                $profile = KoperasiProfile::create($profileData);
            }

            DB::commit();

            return response()->json([
                'message' => 'Koperasi profile saved successfully',
                'profile' => $profile->load(['creator', 'updater'])
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to save koperasi profile',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload logo for the koperasi profile.
     */
    public function uploadLogo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'logo' => 'required|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile) {
            return response()->json([
                'message' => 'No active koperasi profile found. Please create one first.'
            ], 404);
        }

        try {
            // Delete old logo if exists
            if ($profile->logo_path && Storage::disk('public')->exists($profile->logo_path)) {
                Storage::disk('public')->delete($profile->logo_path);
            }

            // Upload new logo
            $logoPath = $request->file('logo')->store('koperasi', 'public');

            $profile->update([
                'logo_path' => $logoPath,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'message' => 'Logo uploaded successfully',
                'logo_url' => $profile->logo_url
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to upload logo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove logo from the koperasi profile.
     */
    public function deleteLogo()
    {
        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile) {
            return response()->json([
                'message' => 'No active koperasi profile found.'
            ], 404);
        }

        try {
            // Delete logo file if exists
            if ($profile->logo_path && Storage::disk('public')->exists($profile->logo_path)) {
                Storage::disk('public')->delete($profile->logo_path);
            }

            $profile->update([
                'logo_path' => null,
                'updated_by' => auth()->id()
            ]);

            return response()->json([
                'message' => 'Logo removed successfully'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to remove logo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get the profile for document printing.
     */
    public function getForDocuments()
    {
        $profile = KoperasiProfile::getActiveProfile();

        if (!$profile) {
            return response()->json([
                'message' => 'No koperasi profile found'
            ], 404);
        }

        return response()->json([
            'profile' => [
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
            ]
        ]);
    }
}
