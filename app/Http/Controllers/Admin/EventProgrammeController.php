<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\EventProgramme;
use App\Models\EventProgrammeRegistration;
use App\Services\EventProgrammeRegistrationService;
use App\Services\NotificationsService;
use App\Services\RealTimeNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use App\Support\AdminPanel;

class EventProgrammeController extends Controller
{
    public function __construct(
        protected EventProgrammeRegistrationService $registrationService
    ) {
    }

    private function getAdminId(): ?int
    {
        return AdminPanel::adminId();
    }

    private function authorizeProgramme(EventProgramme $programme): void
    {
        if ((int) $programme->admin_id !== (int) $this->getAdminId()) {
            abort(403);
        }
    }

    public function index()
    {
        $adminId = $this->getAdminId();
        $today = Carbon::today()->format('Y-m-d');

        $upcomingProgrammes = EventProgramme::where('admin_id', $adminId)
            ->where('programme_date', '>=', $today)
            ->withCount(['confirmedRegistrations'])
            ->orderBy('programme_date', 'asc')
            ->paginate(10, ['*'], 'upcoming_page')
            ->withQueryString();

        $pastProgrammes = EventProgramme::where('admin_id', $adminId)
            ->where('programme_date', '<', $today)
            ->withCount(['confirmedRegistrations'])
            ->orderBy('programme_date', 'desc')
            ->paginate(10, ['*'], 'past_page')
            ->withQueryString();

        return view('admin.event_programmes.index', compact('upcomingProgrammes', 'pastProgrammes'));
    }

    public function create()
    {
        return view('admin.event_programmes.create');
    }

    public function store(Request $request, RealTimeNotificationService $pushService)
    {
        $validated = $this->validateProgramme($request);
        $adminId = $this->getAdminId();

        $data = $this->buildProgrammePayload($request, $validated);
        $data['admin_id'] = $adminId;

        if ($request->hasFile('banner_image')) {
            $data['banner_image'] = $request->file('banner_image')->store('event_programme_banners', 'public');
        }

        if ($request->hasFile('payment_qr_image')) {
            $data['payment_qr_image'] = $request->file('payment_qr_image')->store('event_programme_qr', 'public');
        }

        $programme = EventProgramme::create($data);

        if ($programme->status === 'active') {
            try {
                $notificationService = new NotificationsService($pushService);
                $notificationService->createEventProgrammeAddedNotification($adminId, $programme);
            } catch (\Throwable $e) {
                Log::warning('Failed to send programme notification: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('admin.event-programmes.index')
            ->with('success', 'Event programme created successfully.');
    }

    public function edit(EventProgramme $eventProgramme)
    {
        $this->authorizeProgramme($eventProgramme);

        return view('admin.event_programmes.edit', compact('eventProgramme'));
    }

    public function update(Request $request, EventProgramme $eventProgramme)
    {
        $this->authorizeProgramme($eventProgramme);

        $validated = $this->validateProgramme($request);
        $data = $this->buildProgrammePayload($request, $validated);

        if ($request->hasFile('banner_image')) {
            if ($eventProgramme->banner_image) {
                Storage::disk('public')->delete($eventProgramme->banner_image);
            }
            $data['banner_image'] = $request->file('banner_image')->store('event_programme_banners', 'public');
        }

        if ($request->hasFile('payment_qr_image')) {
            if ($eventProgramme->payment_qr_image) {
                Storage::disk('public')->delete($eventProgramme->payment_qr_image);
            }
            $data['payment_qr_image'] = $request->file('payment_qr_image')->store('event_programme_qr', 'public');
        }

        $eventProgramme->update($data);

        return redirect()
            ->route('admin.event-programmes.index')
            ->with('success', 'Event programme updated successfully.');
    }

    public function destroy(EventProgramme $eventProgramme)
    {
        $this->authorizeProgramme($eventProgramme);

        if ($eventProgramme->banner_image) {
            Storage::disk('public')->delete($eventProgramme->banner_image);
        }
        if ($eventProgramme->payment_qr_image) {
            Storage::disk('public')->delete($eventProgramme->payment_qr_image);
        }

        foreach ($eventProgramme->registrations as $registration) {
            if ($registration->payment_screenshot) {
                Storage::disk('public')->delete($registration->payment_screenshot);
            }
        }

        $eventProgramme->delete();

        return redirect()
            ->route('admin.event-programmes.index')
            ->with('success', 'Event programme deleted successfully.');
    }

    public function registrations(EventProgramme $eventProgramme, Request $request)
    {
        $this->authorizeProgramme($eventProgramme);

        $query = EventProgrammeRegistration::where('event_programme_id', $eventProgramme->id)
            ->with(['customer', 'members']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->whereHas('customer', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('mobile', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status') && in_array($request->status, ['confirmed', 'cancelled'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status') && in_array($request->payment_status, ['not_required', 'pending', 'submitted', 'paid', 'rejected'], true)) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('transport_preference') && in_array($request->transport_preference, ['mmlp', 'self'], true)) {
            $query->where('transport_preference', $request->transport_preference);
        }

        $registrations = $query->orderByDesc('updated_at')->paginate(20)->withQueryString();
        $summary = $this->registrationService->getReportSummary($eventProgramme);

        // Customers available for admin-assisted registration
        $registeredCustomerIds = EventProgrammeRegistration::where('event_programme_id', $eventProgramme->id)
            ->pluck('customer_id');
        $availableCustomers = Customer::where('admin_id', $this->getAdminId())
            ->whereNotIn('id', $registeredCustomerIds)
            ->orderBy('name')
            ->get(['id', 'name', 'mobile']);

        return view('admin.event_programmes.registrations', compact(
            'eventProgramme',
            'registrations',
            'summary',
            'availableCustomers'
        ));
    }

    public function storeRegistration(Request $request, EventProgramme $eventProgramme)
    {
        $this->authorizeProgramme($eventProgramme);

        $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'adults_count' => 'required|integer|min:0',
            'children_count' => 'required|integer|min:0',
            'jain_meals_count' => 'nullable|integer|min:0',
            'pre_sunset_meals_count' => 'nullable|integer|min:0',
            'breakfast_count' => 'nullable|integer|min:0',
            'lunch_count' => 'nullable|integer|min:0',
            'dinner_count' => 'nullable|integer|min:0',
            'snacks_count' => 'nullable|integer|min:0',
            'transport_preference' => 'required|in:mmlp,self',
            'mmlp_transport_count' => 'nullable|integer|min:0',
            'payment_status' => 'nullable|in:not_required,pending,submitted,paid,rejected',
            'payment_reference' => 'nullable|string|max:120',
            'payment_remark' => 'nullable|string|max:255',
            'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'status' => 'required|in:confirmed,cancelled',
            'notes' => 'nullable|string|max:1000',
        ]);

        $customer = Customer::where('admin_id', $this->getAdminId())
            ->findOrFail($request->customer_id);

        $this->registrationService->saveRegistration(
            $eventProgramme,
            $customer,
            $request->all(),
            $request->file('payment_screenshot'),
            true
        );

        return redirect()
            ->route('admin.event-programmes.registrations', $eventProgramme->id)
            ->with('success', 'Registration saved for ' . $customer->name . '.');
    }

    public function editRegistration(EventProgramme $eventProgramme, EventProgrammeRegistration $registration)
    {
        $this->authorizeProgramme($eventProgramme);

        if ((int) $registration->event_programme_id !== (int) $eventProgramme->id) {
            abort(404);
        }

        $registration->load('customer');

        return view('admin.event_programmes.edit_registration', compact('eventProgramme', 'registration'));
    }

    public function updateRegistration(Request $request, EventProgramme $eventProgramme, EventProgrammeRegistration $registration)
    {
        $this->authorizeProgramme($eventProgramme);

        if ((int) $registration->event_programme_id !== (int) $eventProgramme->id) {
            abort(404);
        }

        $request->validate([
            'adults_count' => 'required|integer|min:0',
            'children_count' => 'required|integer|min:0',
            'jain_meals_count' => 'nullable|integer|min:0',
            'pre_sunset_meals_count' => 'nullable|integer|min:0',
            'breakfast_count' => 'nullable|integer|min:0',
            'lunch_count' => 'nullable|integer|min:0',
            'dinner_count' => 'nullable|integer|min:0',
            'snacks_count' => 'nullable|integer|min:0',
            'transport_preference' => 'required|in:mmlp,self',
            'mmlp_transport_count' => 'nullable|integer|min:0',
            'payment_status' => 'nullable|in:not_required,pending,submitted,paid,rejected',
            'payment_reference' => 'nullable|string|max:120',
            'payment_remark' => 'nullable|string|max:255',
            'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'status' => 'required|in:confirmed,cancelled',
            'notes' => 'nullable|string|max:1000',
        ]);

        $this->registrationService->saveRegistration(
            $eventProgramme,
            $registration->customer,
            $request->all(),
            $request->file('payment_screenshot'),
            true
        );

        return redirect()
            ->route('admin.event-programmes.registrations', $eventProgramme->id)
            ->with('success', 'Registration updated for ' . $registration->customer->name . '.');
    }

    public function verifyPayment(Request $request, EventProgramme $eventProgramme, EventProgrammeRegistration $registration)
    {
        $this->authorizeProgramme($eventProgramme);

        if ((int) $registration->event_programme_id !== (int) $eventProgramme->id) {
            abort(404);
        }

        $validated = $request->validate([
            'payment_status' => 'required|in:paid,rejected,pending',
            'payment_remark' => 'nullable|string|max:255',
        ]);

        $registration->update([
            'payment_status' => $validated['payment_status'],
            'payment_remark' => $validated['payment_remark'] ?? null,
            'payment_verified_at' => $validated['payment_status'] === 'paid' ? now() : null,
            'updated_by_admin' => true,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Payment status updated to ' . ucfirst($validated['payment_status']) . '.');
    }

    public function reports(EventProgramme $eventProgramme)
    {
        $this->authorizeProgramme($eventProgramme);

        $summary = $this->registrationService->getReportSummary($eventProgramme);

        $confirmedRegistrations = EventProgrammeRegistration::where('event_programme_id', $eventProgramme->id)
            ->where('status', 'confirmed')
            ->with(['customer.familyMembers', 'members'])
            ->orderBy('created_at', 'asc')
            ->paginate(20, ['*'], 'confirmed_page')
            ->withQueryString();

        $pendingPaymentRegistrations = EventProgrammeRegistration::where('event_programme_id', $eventProgramme->id)
            ->where('status', 'confirmed')
            ->whereIn('payment_status', ['pending', 'submitted', 'rejected'])
            ->with(['customer.familyMembers', 'members'])
            ->orderBy('created_at', 'asc')
            ->paginate(20, ['*'], 'pending_page')
            ->withQueryString();

        return view('admin.event_programmes.reports', compact(
            'eventProgramme',
            'summary',
            'confirmedRegistrations',
            'pendingPaymentRegistrations'
        ));
    }

    public function exportReportCsv(EventProgramme $eventProgramme, Request $request)
    {
        $this->authorizeProgramme($eventProgramme);

        $scope = $request->query('scope', 'all');

        $query = EventProgrammeRegistration::where('event_programme_id', $eventProgramme->id)
            ->where('status', 'confirmed')
            ->with(['customer', 'members'])
            ->orderBy('created_at', 'asc');

        if ($scope === 'pending_payments') {
            $query->whereIn('payment_status', ['pending', 'submitted', 'rejected']);
        }

        $registrations = $query->get();
        $filename = 'programme_' . $eventProgramme->id . '_' . $scope . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($registrations) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Member Name',
                'Mobile',
                'Adults',
                'Children',
                'Total Members',
                'Family Members Attending',
                'Jain Meals',
                'Regular Meals',
                'Pre-Sunset Meals',
                'Breakfast',
                'Lunch',
                'Snacks',
                'Dinner',
                'Transport Preference',
                'MMLP Transport Count',
                'Own Transport Count',
                'Payment Status',
                'Payment Amount',
                'Payment Reference',
                'Notes',
                'Registered At',
            ]);

            foreach ($registrations as $reg) {
                $attendeeSummary = ($reg->members ?? collect())->map(function ($att) {
                    $meals = [];
                    if ($att->breakfast) $meals[] = 'Breakfast';
                    if ($att->lunch) $meals[] = 'Lunch';
                    if ($att->snacks) $meals[] = 'Snacks';
                    if ($att->dinner) $meals[] = 'Dinner';
                    if ($att->jain_food) $meals[] = 'Jain';
                    if ($att->pre_sunset_meal) $meals[] = 'Pre-Sunset';

                    $role = $att->relationship ?: ucfirst((string) $att->person_type);
                    $transport = strtoupper((string) ($att->transport_preference ?: 'self'));
                    return $att->member_name . ' (' . $role . ', ' . $transport . (!empty($meals) ? ': ' . implode('/', $meals) : '') . ')';
                })->implode(' | ');

                fputcsv($handle, [
                    $reg->customer->name ?? '',
                    $reg->customer->mobile ?? '',
                    $reg->adults_count,
                    $reg->children_count,
                    $reg->total_members,
                    $attendeeSummary,
                    $reg->jain_meals_count,
                    $reg->regular_meals_count,
                    $reg->pre_sunset_meals_count,
                    $reg->breakfast_count,
                    $reg->lunch_count,
                    $reg->snacks_count,
                    $reg->dinner_count,
                    strtoupper($reg->transport_preference),
                    $reg->mmlp_transport_count,
                    $reg->own_transport_count,
                    ucfirst(str_replace('_', ' ', $reg->payment_status)),
                    $reg->payment_amount ?? '0.00',
                    $reg->payment_reference ?? '',
                    $reg->notes ?? '',
                    $reg->created_at ? $reg->created_at->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s') : '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validateProgramme(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:200',
            'programme_date' => 'required|date',
            'venue' => 'required|string|max:255',
            'arrival_at' => 'nullable|date',
            'departure_at' => 'nullable|date|after_or_equal:arrival_at',
            'schedule' => 'nullable|string',
            'food_notes' => 'nullable|string',
            'pre_sunset_notes' => 'nullable|string|max:255',
            'transport_mode' => 'required|in:mmlp,self,both',
            'transport_details' => 'nullable|string',
            'transport_options' => 'nullable|array',
            'transport_options.*.key' => 'nullable|string|max:60',
            'transport_options.*.label' => 'nullable|string|max:120',
            'transport_options.*.mode' => 'nullable|in:mmlp,self',
            'transport_options.*.details' => 'nullable|string|max:255',
            'last_confirmation_date' => 'required|date',
            'cancellation_policy' => 'nullable|string',
            'coordinator_name' => 'required|string|max:150',
            'coordinator_contact' => 'required|string|max:50',
            'registration_fee' => 'nullable|numeric|min:0|required_if:is_paid,1',
            'fee_type' => 'nullable|in:per_person,per_family',
            'payment_instructions' => 'nullable|string',
            'payment_qr_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'banner_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'status' => 'required|in:active,inactive',
        ]);
    }

    private function buildProgrammePayload(Request $request, array $validated): array
    {
        $isPaid = $request->boolean('is_paid');
        $customTransport = [];
        $usedKeys = [];

        foreach ((array) ($validated['transport_options'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $rawKey = trim((string) ($row['key'] ?? ''));
            $baseKey = $rawKey !== '' ? \Illuminate\Support\Str::slug($rawKey, '_') : \Illuminate\Support\Str::slug($label, '_');
            if ($baseKey === '') {
                $baseKey = 'option';
            }
            $key = $baseKey;
            $suffix = 2;
            while (in_array($key, $usedKeys, true)) {
                $key = $baseKey . '_' . $suffix++;
            }
            $usedKeys[] = $key;

            $customTransport[] = [
                'key' => $key,
                'label' => $label,
                'mode' => ($row['mode'] ?? 'mmlp') === 'self' ? 'self' : 'mmlp',
                'details' => isset($row['details']) && trim((string) $row['details']) !== ''
                    ? trim((string) $row['details'])
                    : null,
            ];
        }

        return [
            'name' => $validated['name'],
            'programme_date' => $validated['programme_date'],
            'venue' => $validated['venue'],
            'arrival_at' => $validated['arrival_at'] ?? null,
            'departure_at' => $validated['departure_at'] ?? null,
            'schedule' => $validated['schedule'] ?? null,
            'has_breakfast' => $request->boolean('has_breakfast'),
            'has_lunch' => $request->boolean('has_lunch'),
            'has_dinner' => $request->boolean('has_dinner'),
            'has_snacks' => $request->boolean('has_snacks'),
            'food_notes' => $validated['food_notes'] ?? null,
            'jain_food_available' => $request->boolean('jain_food_available'),
            'pre_sunset_meal_available' => $request->boolean('pre_sunset_meal_available'),
            'pre_sunset_notes' => $validated['pre_sunset_notes'] ?? null,
            'transport_mode' => $validated['transport_mode'],
            'transport_details' => $validated['transport_details'] ?? null,
            'transport_options' => !empty($customTransport) ? $customTransport : null,
            'last_confirmation_date' => $validated['last_confirmation_date'],
            'cancellation_policy' => $validated['cancellation_policy'] ?? null,
            'coordinator_name' => $validated['coordinator_name'],
            'coordinator_contact' => $validated['coordinator_contact'],
            'is_paid' => $isPaid,
            'registration_fee' => $isPaid ? ($validated['registration_fee'] ?? 0) : null,
            'fee_type' => $isPaid ? ($validated['fee_type'] ?? 'per_family') : 'per_family',
            'payment_instructions' => $isPaid ? ($validated['payment_instructions'] ?? null) : null,
            'status' => $validated['status'],
        ];
    }
}
