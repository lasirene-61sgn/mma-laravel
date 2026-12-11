<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\EventProgramme;
use App\Models\EventProgrammeRegistration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EventProgrammeRegistrationService
{
    /**
     * Validate and normalize registration payload for either a member or an admin.
     *
     * @throws ValidationException
     */
    public function preparePayload(
        EventProgramme $programme,
        array $input,
        ?EventProgrammeRegistration $existing = null,
        ?UploadedFile $screenshotFile = null,
        bool $isAdmin = false
    ): array {
        $status = $input['status'] ?? ($existing?->status ?? 'confirmed');
        $adults = max(0, (int) ($input['adults_count'] ?? 0));
        $children = max(0, (int) ($input['children_count'] ?? 0));
        $totalMembers = $adults + $children;

        if ($status === 'confirmed' && $totalMembers < 1) {
            throw ValidationException::withMessages([
                'adults_count' => ['At least 1 family member (adult or child) must attend.'],
            ]);
        }

        $jainMeals = $programme->jain_food_available ? max(0, (int) ($input['jain_meals_count'] ?? 0)) : 0;
        if ($jainMeals > $totalMembers) {
            throw ValidationException::withMessages([
                'jain_meals_count' => ['Jain meals count cannot exceed total attending members (' . $totalMembers . ').'],
            ]);
        }

        $preSunsetMeals = ($status !== 'cancelled' && $programme->pre_sunset_meal_available)
            ? max(0, (int) ($input['pre_sunset_meals_count'] ?? 0))
            : 0;
        if ($preSunsetMeals > $totalMembers) {
            throw ValidationException::withMessages([
                'pre_sunset_meals_count' => ['Pre-sunset meals count cannot exceed total attending members (' . $totalMembers . ').'],
            ]);
        }

        $mealCountConfig = [
            'breakfast_count' => ['enabled' => (bool) $programme->has_breakfast, 'label' => 'Breakfast count'],
            'lunch_count' => ['enabled' => (bool) $programme->has_lunch, 'label' => 'Lunch count'],
            'dinner_count' => ['enabled' => (bool) $programme->has_dinner, 'label' => 'Dinner count'],
            'snacks_count' => ['enabled' => (bool) $programme->has_snacks, 'label' => 'Snacks count'],
        ];

        $mealCounts = [];
        foreach ($mealCountConfig as $field => $meta) {
            $val = ($status !== 'cancelled' && $meta['enabled'])
                ? max(0, (int) ($input[$field] ?? 0))
                : 0;

            if ($val > $totalMembers) {
                throw ValidationException::withMessages([
                    $field => [$meta['label'] . ' cannot exceed total attending members (' . $totalMembers . ').'],
                ]);
            }

            $mealCounts[$field] = $val;
        }

        $regularMeals = max(0, $totalMembers - $jainMeals);

        // Transport rules
        $transportPref = $input['transport_preference'] ?? 'self';
        if ($programme->transport_mode === 'self') {
            $transportPref = 'self';
        }

        if ($transportPref === 'mmlp' && $totalMembers > 0) {
            $mmlpCount = (int) ($input['mmlp_transport_count'] ?? $totalMembers);
            if ($mmlpCount < 1 || $mmlpCount > $totalMembers) {
                throw ValidationException::withMessages([
                    'mmlp_transport_count' => ['Members requiring MMLP transport must be between 1 and ' . $totalMembers . '.'],
                ]);
            }
        } else {
            $transportPref = 'self';
            $mmlpCount = 0;
        }
        $ownTransportCount = max(0, $totalMembers - $mmlpCount);

        // Handle payment screenshot upload
        $screenshotPath = $existing?->payment_screenshot;
        if ($screenshotFile) {
            if ($screenshotPath) {
                Storage::disk('public')->delete($screenshotPath);
            }
            $screenshotPath = $screenshotFile->store('event_programme_payments', 'public');
        }

        // Payment amount & status
        $paymentAmount = $status === 'cancelled'
            ? 0.0
            : $programme->calculateExpectedFee($totalMembers);

        $paymentStatus = $existing?->payment_status ?? ($programme->is_paid ? 'pending' : 'not_required');
        $paymentVerifiedAt = $existing?->payment_verified_at;
        $paymentRemark = $input['payment_remark'] ?? $existing?->payment_remark;

        if (!$programme->is_paid) {
            $paymentStatus = 'not_required';
            $paymentAmount = 0.0;
            $paymentVerifiedAt = null;
        } elseif ($isAdmin && isset($input['payment_status'])) {
            $paymentStatus = $input['payment_status'];
            $paymentVerifiedAt = $paymentStatus === 'paid' ? ($paymentVerifiedAt ?? now()) : null;
        } else {
            // Member submission flow
            if ($screenshotFile) {
                $paymentStatus = 'submitted';
                $paymentVerifiedAt = null;
                $paymentRemark = null;
            } elseif (!$existing) {
                $paymentStatus = 'pending';
            } elseif ($existing->payment_status === 'not_required') {
                $paymentStatus = 'pending';
            }
        }

        return [
            'adults_count' => $adults,
            'children_count' => $children,
            'total_members' => $totalMembers,
            'jain_meals_count' => $jainMeals,
            'regular_meals_count' => $regularMeals,
            'pre_sunset_meals_count' => $preSunsetMeals,
            'breakfast_count' => $mealCounts['breakfast_count'],
            'lunch_count' => $mealCounts['lunch_count'],
            'dinner_count' => $mealCounts['dinner_count'],
            'snacks_count' => $mealCounts['snacks_count'],
            'transport_preference' => $transportPref,
            'mmlp_transport_count' => $mmlpCount,
            'own_transport_count' => $ownTransportCount,
            'payment_status' => $paymentStatus,
            'payment_amount' => $paymentAmount,
            'payment_screenshot' => $screenshotPath,
            'payment_reference' => $input['payment_reference'] ?? $existing?->payment_reference,
            'payment_remark' => $paymentRemark,
            'payment_verified_at' => $paymentVerifiedAt,
            'status' => $status,
            'notes' => $input['notes'] ?? $existing?->notes,
            'updated_by_admin' => $isAdmin,
        ];
    }

    /**
     * Save or update a registration for a customer on a programme.
     */
    public function saveRegistration(
        EventProgramme $programme,
        Customer $customer,
        array $input,
        ?UploadedFile $screenshotFile = null,
        bool $isAdmin = false
    ): EventProgrammeRegistration {
        $existing = EventProgrammeRegistration::where('event_programme_id', $programme->id)
            ->where('customer_id', $customer->id)
            ->first();

        $payload = $this->preparePayload($programme, $input, $existing, $screenshotFile, $isAdmin);

        if ($existing) {
            $existing->update($payload);
            return $existing->fresh(['customer', 'programme']);
        }

        $payload['event_programme_id'] = $programme->id;
        $payload['customer_id'] = $customer->id;

        return EventProgrammeRegistration::create($payload)->load(['customer', 'programme']);
    }

    /**
     * Aggregate Committee Report totals for a programme (confirmed registrations only).
     */
    public function getReportSummary(EventProgramme $programme): array
    {
        $baseQuery = EventProgrammeRegistration::where('event_programme_id', $programme->id)
            ->where('status', 'confirmed');

        $agg = (clone $baseQuery)->selectRaw('
            COUNT(*) as total_families,
            COALESCE(SUM(adults_count), 0) as total_adults,
            COALESCE(SUM(children_count), 0) as total_children,
            COALESCE(SUM(total_members), 0) as total_members,
            COALESCE(SUM(jain_meals_count), 0) as jain_meals_required,
            COALESCE(SUM(regular_meals_count), 0) as regular_meals_required,
            COALESCE(SUM(pre_sunset_meals_count), 0) as pre_sunset_meals_required,
            COALESCE(SUM(breakfast_count), 0) as breakfast_meals_required,
            COALESCE(SUM(lunch_count), 0) as lunch_meals_required,
            COALESCE(SUM(dinner_count), 0) as dinner_meals_required,
            COALESCE(SUM(snacks_count), 0) as snacks_meals_required,
            COALESCE(SUM(mmlp_transport_count), 0) as mmlp_transport_members,
            COALESCE(SUM(own_transport_count), 0) as own_transport_members
        ')->first();

        $pendingPaymentsCount = (clone $baseQuery)
            ->whereIn('payment_status', ['pending', 'submitted', 'rejected'])
            ->count();

        $submittedPaymentsCount = (clone $baseQuery)
            ->where('payment_status', 'submitted')
            ->count();

        $verifiedPaymentsCount = (clone $baseQuery)
            ->where('payment_status', 'paid')
            ->count();

        $cancelledCount = EventProgrammeRegistration::where('event_programme_id', $programme->id)
            ->where('status', 'cancelled')
            ->count();

        return [
            'total_families' => (int) ($agg->total_families ?? 0),
            'total_adults' => (int) ($agg->total_adults ?? 0),
            'total_children' => (int) ($agg->total_children ?? 0),
            'total_members' => (int) ($agg->total_members ?? 0),
            'jain_meals_required' => (int) ($agg->jain_meals_required ?? 0),
            'regular_meals_required' => (int) ($agg->regular_meals_required ?? 0),
            'pre_sunset_meals_required' => (int) ($agg->pre_sunset_meals_required ?? 0),
            'breakfast_meals_required' => (int) ($agg->breakfast_meals_required ?? 0),
            'lunch_meals_required' => (int) ($agg->lunch_meals_required ?? 0),
            'dinner_meals_required' => (int) ($agg->dinner_meals_required ?? 0),
            'snacks_meals_required' => (int) ($agg->snacks_meals_required ?? 0),
            'mmlp_transport_members' => (int) ($agg->mmlp_transport_members ?? 0),
            'own_transport_members' => (int) ($agg->own_transport_members ?? 0),
            'pending_payments_count' => (int) $pendingPaymentsCount,
            'submitted_payments_count' => (int) $submittedPaymentsCount,
            'verified_payments_count' => (int) $verifiedPaymentsCount,
            'cancelled_count' => (int) $cancelledCount,
        ];
    }
}
