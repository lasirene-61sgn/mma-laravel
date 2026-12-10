<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\EventProgramme;
use App\Models\EventProgrammeRegistration;
use App\Services\EventProgrammeRegistrationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventProgrammeController extends Controller
{
    public function __construct(
        protected EventProgrammeRegistrationService $registrationService
    ) {
    }

    /**
     * List active event programmes for the authenticated customer's admin.
     */
    public function index(Request $request)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        $effectiveCustomerId = $customer->effectiveCustomerId();
        $isViewer = $customer->isFamilyViewer();

        $programmes = EventProgramme::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->with(['registrations' => function ($query) use ($effectiveCustomerId) {
                $query->where('customer_id', $effectiveCustomerId);
            }])
            ->orderBy('programme_date', 'asc')
            ->get();

        $today = Carbon::today()->format('Y-m-d');

        $formatted = $programmes->map(fn (EventProgramme $p) => $this->formatProgramme($p, $isViewer));

        $upcoming = $formatted->filter(
            fn (array $item) => ($item['programme_date'] ?? '') >= $today
        )->values();

        $past = $formatted->filter(
            fn (array $item) => ($item['programme_date'] ?? '') < $today
        )->sortByDesc('programme_date')->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'upcoming_programmes' => $upcoming,
                'past_programmes' => $past,
            ],
        ]);
    }

    /**
     * Show a single active event programme and the customer's registration.
     */
    public function show(Request $request, int $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        $effectiveCustomerId = $customer->effectiveCustomerId();

        $programme = EventProgramme::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->with(['registrations' => function ($query) use ($effectiveCustomerId) {
                $query->where('customer_id', $effectiveCustomerId);
            }])
            ->first();

        if (!$programme) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event programme not found or access denied.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->formatProgramme($programme, $customer->isFamilyViewer()),
        ]);
    }

    /**
     * Create or update registration (before last_confirmation_date).
     */
    public function register(Request $request, int $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        if ($customer->isFamilyViewer()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Family Viewer accounts have view-only access. Only the primary member can register or modify event registrations.',
            ], 403);
        }

        $programme = EventProgramme::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        if (!$programme) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event programme not found or access denied.',
            ], 404);
        }

        if (!$programme->is_registration_open) {
            return response()->json([
                'status' => 'error',
                'message' => 'Registration and modifications are locked after ' . $programme->last_confirmation_date?->format('Y-m-d') . '. Please contact the coordinator (' . $programme->coordinator_name . ': ' . $programme->coordinator_contact . ').',
            ], 403);
        }

        $validated = $request->validate([
            'adults_count' => 'required|integer|min:0',
            'children_count' => 'required|integer|min:0',
            'jain_meals_count' => 'nullable|integer|min:0',
            'pre_sunset_meals_count' => 'nullable|integer|min:0',
            'transport_preference' => 'required|in:mmlp,self',
            'mmlp_transport_count' => 'nullable|integer|min:0',
            'payment_reference' => 'nullable|string|max:120',
            'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['status'] = 'confirmed';

        $registration = $this->registrationService->saveRegistration(
            $programme,
            $customer,
            $validated,
            $request->file('payment_screenshot'),
            false
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Event registration saved successfully.',
            'data' => $registration,
        ]);
    }

    /**
     * Cancel an existing registration (before last_confirmation_date).
     */
    public function cancel(Request $request, int $id)
    {
        $customer = Auth::guard('sanctum')->user();

        if (!$customer || !$customer->admin_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid customer data.',
            ], 400);
        }

        if ($customer->isFamilyViewer()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Family Viewer accounts have view-only access. Only the primary member can register or modify event registrations.',
            ], 403);
        }

        $programme = EventProgramme::where('id', $id)
            ->where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->first();

        if (!$programme) {
            return response()->json([
                'status' => 'error',
                'message' => 'Event programme not found or access denied.',
            ], 404);
        }

        if (!$programme->is_registration_open) {
            return response()->json([
                'status' => 'error',
                'message' => 'Modifications are locked after the confirmation deadline. Please contact the coordinator.',
            ], 403);
        }

        $registration = EventProgrammeRegistration::where('event_programme_id', $programme->id)
            ->where('customer_id', $customer->id)
            ->first();

        if (!$registration) {
            return response()->json([
                'status' => 'error',
                'message' => 'No registration found to cancel.',
            ], 404);
        }

        $registration->update([
            'status' => 'cancelled',
            'updated_by_admin' => false,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Event registration cancelled successfully.',
            'data' => $registration->fresh(),
        ]);
    }

    private function formatProgramme(EventProgramme $programme, bool $isViewer = false): array
    {
        $myRegistration = $programme->registrations->first();

        return [
            'id' => $programme->id,
            'name' => $programme->name,
            'programme_date' => $programme->programme_date?->format('Y-m-d'),
            'venue' => $programme->venue,
            'arrival_at' => $programme->arrival_at?->toIso8601String(),
            'departure_at' => $programme->departure_at?->toIso8601String(),
            'schedule' => $programme->schedule,
            'food_arrangements' => [
                'breakfast' => (bool) $programme->has_breakfast,
                'lunch' => (bool) $programme->has_lunch,
                'dinner' => (bool) $programme->has_dinner,
                'snacks' => (bool) $programme->has_snacks,
                'included_meals' => $programme->getIncludedMealsList(),
                'jain_food_available' => (bool) $programme->jain_food_available,
                'pre_sunset_meal_available' => (bool) $programme->pre_sunset_meal_available,
                'pre_sunset_notes' => $programme->pre_sunset_notes,
                'food_notes' => $programme->food_notes,
            ],
            'transport_arrangements' => [
                'mode' => $programme->transport_mode,
                'mode_label' => $programme->transport_mode_label,
                'details' => $programme->transport_details,
            ],
            'last_confirmation_date' => $programme->last_confirmation_date?->format('Y-m-d'),
            'is_registration_open' => $programme->is_registration_open,
            'is_read_only' => $isViewer,
            'can_register' => !$isViewer && $programme->is_registration_open,
            'can_modify' => !$isViewer && $programme->is_registration_open,
            'cancellation_policy' => $programme->cancellation_policy,
            'coordinator' => [
                'name' => $programme->coordinator_name,
                'contact' => $programme->coordinator_contact,
            ],
            'payment' => [
                'is_paid' => (bool) $programme->is_paid,
                'registration_fee' => $programme->registration_fee,
                'fee_type' => $programme->fee_type,
                'instructions' => $programme->payment_instructions,
                'qr_image_url' => $programme->payment_qr_image_url,
            ],
            'banner_image_url' => $programme->banner_image_url,
            'status' => $programme->status,
            'my_registration' => $myRegistration,
        ];
    }
}
