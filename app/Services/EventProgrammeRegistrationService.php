<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\EventProgramme;
use App\Models\EventProgrammeRegistration;
use App\Models\FamilyMember;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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
        } elseif ($status === 'cancelled') {
            $paymentStatus = $existing?->payment_status === 'paid' ? 'paid' : 'pending';
            $paymentAmount = 0.0;
        } elseif ($isAdmin && isset($input['payment_status'])) {
            $paymentStatus = $input['payment_status'];
            $paymentVerifiedAt = $paymentStatus === 'paid' ? ($paymentVerifiedAt ?? now()) : null;
        } else {
            // Member submission flow: uploading screenshot or providing payment reference marks payment as submitted
            $submittedReference = isset($input['payment_reference']) ? trim((string) $input['payment_reference']) : '';
            $hasSubmittedProof = (bool) $screenshotFile
                || ($submittedReference !== '' && $existing?->payment_status !== 'paid');

            if ($hasSubmittedProof) {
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

        $attendeeRows = null;
        $status = $input['status'] ?? ($existing?->status ?? 'confirmed');

        if ($status !== 'cancelled' && isset($input['attendees']) && is_array($input['attendees'])) {
            [$attendeeRows, $derivedCounts] = $this->normalizeAttendees($programme, $customer, $input['attendees']);
            $input = array_merge($input, $derivedCounts);
        }

        $payload = $this->preparePayload($programme, $input, $existing, $screenshotFile, $isAdmin);

        return DB::transaction(function () use ($programme, $customer, $existing, $payload, $attendeeRows, $status) {
            if ($existing) {
                $existing->update($payload);
                $registration = $existing;
            } else {
                $payload['event_programme_id'] = $programme->id;
                $payload['customer_id'] = $customer->id;
                $registration = EventProgrammeRegistration::create($payload);
            }

            if ($status === 'cancelled') {
                $registration->members()->delete();
            } elseif (is_array($attendeeRows)) {
                $registration->members()->delete();
                if (!empty($attendeeRows)) {
                    $registration->members()->createMany($attendeeRows);
                }
            }

            return $registration->fresh(['customer', 'programme', 'members']);
        });
    }

    /**
     * Update payment details (reference/screenshot) and/or notes on an existing registration.
     */
    public function updatePayment(
        EventProgramme $programme,
        EventProgrammeRegistration $registration,
        array $input,
        ?UploadedFile $screenshotFile = null
    ): EventProgrammeRegistration {
        $screenshotPath = $registration->payment_screenshot;
        if ($screenshotFile) {
            if ($screenshotPath) {
                Storage::disk('public')->delete($screenshotPath);
            }
            $screenshotPath = $screenshotFile->store('event_programme_payments', 'public');
        }

        $paymentReference = array_key_exists('payment_reference', $input)
            ? ($input['payment_reference'] !== null && trim((string) $input['payment_reference']) !== ''
                ? trim((string) $input['payment_reference'])
                : null)
            : $registration->payment_reference;

        $notes = array_key_exists('notes', $input)
            ? $input['notes']
            : $registration->notes;

        $paymentStatus = $registration->payment_status;
        $paymentVerifiedAt = $registration->payment_verified_at;
        $paymentRemark = $registration->payment_remark;

        if (!$programme->is_paid) {
            $paymentStatus = 'not_required';
            $paymentVerifiedAt = null;
        } else {
            $hasSubmittedProof = (bool) $screenshotFile
                || (!empty($paymentReference) && $registration->payment_status !== 'paid');

            if ($hasSubmittedProof) {
                $paymentStatus = 'submitted';
                $paymentVerifiedAt = null;
                $paymentRemark = null;
            }
        }

        $registration->update([
            'payment_screenshot' => $screenshotPath,
            'payment_reference' => $paymentReference,
            'payment_status' => $paymentStatus,
            'payment_verified_at' => $paymentVerifiedAt,
            'payment_remark' => $paymentRemark,
            'notes' => $notes,
            'updated_by_admin' => false,
        ]);

        return $registration->fresh(['customer', 'programme', 'members']);
    }

    /**
     * Normalize per-person attendee selections (self + family members) and derive aggregate counts.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, mixed>}
     *
     * @throws ValidationException
     */
    public function normalizeAttendees(EventProgramme $programme, Customer $customer, array $attendees): array
    {
        $familyMembers = FamilyMember::where('customer_id', $customer->id)
            ->get()
            ->keyBy('id');
        $transportOptionsMap = collect($programme->getTransportOptions())->keyBy('key');

        $seenSelf = false;
        $seenFamilyIds = [];
        $rows = [];

        $adultsCount = 0;
        $childrenCount = 0;
        $breakfastCount = 0;
        $lunchCount = 0;
        $snacksCount = 0;
        $dinnerCount = 0;
        $jainCount = 0;
        $preSunsetCount = 0;
        $mmlpCount = 0;

        foreach ($attendees as $index => $item) {
            if (!is_array($item)) {
                continue;
            }

            if (array_key_exists('attending', $item) && !filter_var($item['attending'], FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $isSelf = !empty($item['is_self']);
            $familyMemberId = $item['family_member_id'] ?? null;
            $inputId = isset($item['id']) && $item['id'] !== '' ? (int) $item['id'] : null;
            $inputName = isset($item['name']) ? trim((string) $item['name']) : '';
            $inputMobile = isset($item['mobile']) ? preg_replace('/\D+/', '', (string) $item['mobile']) : '';

            if (!$isSelf && empty($familyMemberId)) {
                $primaryMobile = preg_replace('/\D+/', '', (string) ($customer->mobile ?? ''));
                if (($inputMobile !== '' && $primaryMobile !== '' && $inputMobile === $primaryMobile)
                    || ($inputName !== '' && strcasecmp($inputName, (string) $customer->name) === 0)) {
                    $isSelf = true;
                } elseif ($inputId !== null && $familyMembers->has($inputId) && ($inputMobile === '' && $inputName === '')) {
                    $familyMemberId = $inputId;
                } else {
                    $matchedFm = $familyMembers->first(function (FamilyMember $fm) use ($inputId, $inputMobile, $inputName) {
                        if ($inputId !== null && (int) $fm->id === $inputId) {
                            return true;
                        }
                        $fmMobile = preg_replace('/\D+/', '', (string) ($fm->mobile ?? ''));
                        if ($inputMobile !== '' && $fmMobile !== '' && $fmMobile === $inputMobile) {
                            return true;
                        }
                        return $inputName !== '' && strcasecmp(trim((string) $fm->name), $inputName) === 0;
                    });

                    if ($matchedFm) {
                        $familyMemberId = $matchedFm->id;
                    } elseif ($inputId !== null && $inputId === (int) $customer->id) {
                        $isSelf = true;
                    }
                }
            }

            if ($isSelf) {
                if ($seenSelf) {
                    throw ValidationException::withMessages([
                        "attendees.{$index}" => ['Primary member can only be selected once.'],
                    ]);
                }
                $seenSelf = true;
                $familyMemberId = null;
                $memberName = $customer->name;
                $relationship = 'Self';
                $defaultPersonType = 'adult';
            } else {
                if (empty($familyMemberId) || !$familyMembers->has((int) $familyMemberId)) {
                    throw ValidationException::withMessages([
                        "attendees.{$index}.family_member_id" => ['Selected family member does not belong to your family profile.'],
                    ]);
                }

                $familyMemberId = (int) $familyMemberId;
                if (in_array($familyMemberId, $seenFamilyIds, true)) {
                    throw ValidationException::withMessages([
                        "attendees.{$index}.family_member_id" => ['Duplicate family member selection is not allowed.'],
                    ]);
                }
                $seenFamilyIds[] = $familyMemberId;

                $fm = $familyMembers->get($familyMemberId);
                $memberName = $fm->name;
                $relationship = $fm->relationship ?? 'Family';
                $defaultPersonType = ($fm->date_of_birth && Carbon::parse($fm->date_of_birth)->age < 18)
                    ? 'child'
                    : 'adult';
            }

            $personType = in_array($item['person_type'] ?? null, ['adult', 'child'], true)
                ? $item['person_type']
                : $defaultPersonType;

            if ($personType === 'child') {
                $childrenCount++;
            } else {
                $adultsCount++;
            }

            $breakfast = $programme->has_breakfast && filter_var($item['breakfast'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $lunch = $programme->has_lunch && filter_var($item['lunch'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $snacks = $programme->has_snacks && filter_var($item['snacks'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $dinner = $programme->has_dinner && filter_var($item['dinner'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $jainFood = $programme->jain_food_available && filter_var($item['jain_food'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $preSunsetMeal = $programme->pre_sunset_meal_available && filter_var($item['pre_sunset_meal'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($breakfast) {
                $breakfastCount++;
            }
            if ($lunch) {
                $lunchCount++;
            }
            if ($snacks) {
                $snacksCount++;
            }
            if ($dinner) {
                $dinnerCount++;
            }
            if ($jainFood) {
                $jainCount++;
            }
            if ($preSunsetMeal) {
                $preSunsetCount++;
            }

            $requestedOptionKey = isset($item['transport_option_key']) && trim((string) $item['transport_option_key']) !== ''
                ? trim((string) $item['transport_option_key'])
                : null;
            $matchedTransportOption = $requestedOptionKey ? $transportOptionsMap->get($requestedOptionKey) : null;

            if ($matchedTransportOption) {
                $transportPref = ($matchedTransportOption['mode'] ?? 'self') === 'mmlp' ? 'mmlp' : 'self';
                $resolvedOptionKey = $matchedTransportOption['key'];
            } else {
                $requestedTransport = $item['transport_preference'] ?? $requestedOptionKey;
                if ($programme->transport_mode === 'self') {
                    $transportPref = 'self';
                } elseif ($programme->transport_mode === 'mmlp') {
                    $transportPref = 'mmlp';
                } else {
                    $transportPref = $requestedTransport === 'mmlp' ? 'mmlp' : 'self';
                }
                $resolvedOptionKey = $requestedOptionKey ?? $transportPref;
            }

            if ($transportPref === 'mmlp') {
                $mmlpCount++;
            }

            $rows[] = [
                'customer_id' => $customer->id,
                'family_member_id' => $familyMemberId,
                'member_name' => $memberName,
                'relationship' => $relationship,
                'person_type' => $personType,
                'breakfast' => $breakfast,
                'lunch' => $lunch,
                'snacks' => $snacks,
                'dinner' => $dinner,
                'jain_food' => $jainFood,
                'pre_sunset_meal' => $preSunsetMeal,
                'transport_preference' => $transportPref,
                'transport_option_key' => $resolvedOptionKey,
            ];
        }

        if (empty($rows)) {
            throw ValidationException::withMessages([
                'attendees' => ['Please select at least 1 family member (or yourself) as attending.'],
            ]);
        }

        $derived = [
            'adults_count' => $adultsCount,
            'children_count' => $childrenCount,
            'breakfast_count' => $breakfastCount,
            'lunch_count' => $lunchCount,
            'snacks_count' => $snacksCount,
            'dinner_count' => $dinnerCount,
            'jain_meals_count' => $jainCount,
            'pre_sunset_meals_count' => $preSunsetCount,
            'transport_preference' => $mmlpCount > 0 ? 'mmlp' : 'self',
            'mmlp_transport_count' => $mmlpCount,
        ];

        return [$rows, $derived];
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
