<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\FamilyMember;
use Illuminate\Validation\ValidationException;

class FamilyViewerSyncService
{
    /**
     * Sync or remove the linked Family Viewer login account for a family member.
     *
     * @throws ValidationException
     */
    public function syncForFamilyMember(Customer $primaryCustomer, FamilyMember $familyMember, bool $enableLogin): ?Customer
    {
        // Only primary members can own family viewer accounts
        if ($primaryCustomer->isFamilyViewer()) {
            return null;
        }

        $existingViewer = Customer::where('family_member_id', $familyMember->id)
            ->where('role', 'family_viewer')
            ->first();

        $mobile = $familyMember->mobile ? trim($familyMember->mobile) : null;

        if (!$enableLogin || empty($mobile)) {
            $familyMember->enable_viewer_login = false;
            $familyMember->saveQuietly();

            if ($existingViewer) {
                $existingViewer->tokens()->delete();
                $existingViewer->delete();
            }

            return null;
        }

        // Check mobile uniqueness across customers (excluding this existing viewer)
        $conflict = Customer::where('mobile', $mobile)
            ->when($existingViewer, fn ($q) => $q->where('id', '!=', $existingViewer->id))
            ->first();

        if ($conflict) {
            throw ValidationException::withMessages([
                'wife_mobile' => ["The mobile number {$mobile} is already registered to another member account ({$conflict->name})."],
                'mobile' => ["The mobile number {$mobile} is already registered to another member account ({$conflict->name})."],
            ]);
        }

        $familyMember->enable_viewer_login = true;
        $familyMember->saveQuietly();

        $viewerAttributes = [
            'admin_id' => $primaryCustomer->admin_id,
            'role' => 'family_viewer',
            'parent_customer_id' => $primaryCustomer->id,
            'family_member_id' => $familyMember->id,
            'village_id' => $primaryCustomer->village_id,
            'area' => $primaryCustomer->area,
            'name' => $familyMember->name,
            'mobile' => $mobile,
            'gender' => $familyMember->gender ?: 'female',
            'date_of_birth' => $familyMember->date_of_birth,
            'anniversary_date' => $familyMember->anniversary_date ?? $primaryCustomer->anniversary_date,
            'gotra' => $familyMember->gotra ?? $primaryCustomer->gotra,
            'city' => $primaryCustomer->city,
            'district' => $primaryCustomer->district,
            'pincode' => $primaryCustomer->pincode,
            'status' => $primaryCustomer->status ?? 'active',
        ];

        if ($existingViewer) {
            $mobileChanged = $existingViewer->mobile !== $mobile;
            $existingViewer->update($viewerAttributes);

            // If mobile number changed, revoke tokens & reset OTP so old number cannot stay logged in
            if ($mobileChanged) {
                $existingViewer->tokens()->delete();
                $existingViewer->otp = null;
                $existingViewer->otp_expires_at = null;
                $existingViewer->save();
            }

            return $existingViewer->fresh();
        }

        return Customer::create($viewerAttributes);
    }

    /**
     * Remove any linked family viewer account when a family member is deleted.
     */
    public function removeForFamilyMember(FamilyMember $familyMember): void
    {
        $viewer = Customer::where('family_member_id', $familyMember->id)
            ->where('role', 'family_viewer')
            ->first();

        if ($viewer) {
            $viewer->tokens()->delete();
            $viewer->delete();
        }
    }
}
