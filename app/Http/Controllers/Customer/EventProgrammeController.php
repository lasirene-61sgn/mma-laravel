<?php

namespace App\Http\Controllers\Customer;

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

    private function authorizeCustomerProgramme(EventProgramme $programme): ?\App\Models\Customer
    {
        $customer = Auth::guard('customer')->user();

        if (!$customer || !$customer->admin_id) {
            return null;
        }

        if ((int) $programme->admin_id !== (int) $customer->admin_id || $programme->status !== 'active') {
            abort(404);
        }

        return $customer;
    }

    public function index()
    {
        $customer = Auth::guard('customer')->user();
        $effectiveCustomerId = $customer->effectiveCustomerId();
        $today = Carbon::today()->format('Y-m-d');

        $programmes = EventProgramme::where('admin_id', $customer->admin_id)
            ->where('status', 'active')
            ->with(['registrations' => function ($query) use ($effectiveCustomerId) {
                $query->where('customer_id', $effectiveCustomerId);
            }])
            ->orderBy('programme_date', 'asc')
            ->get();

        $upcomingProgrammes = $programmes->filter(
            fn (EventProgramme $p) => $p->programme_date && $p->programme_date->format('Y-m-d') >= $today
        )->values();

        $pastProgrammes = $programmes->filter(
            fn (EventProgramme $p) => $p->programme_date && $p->programme_date->format('Y-m-d') < $today
        )->sortByDesc('programme_date')->values();

        return view('customer.event_programmes.index', compact('customer', 'upcomingProgrammes', 'pastProgrammes'));
    }

    public function show(EventProgramme $eventProgramme)
    {
        $customer = $this->authorizeCustomerProgramme($eventProgramme);
        if (!$customer) {
            return redirect()->route('customer.dashboard')->with('error', 'Invalid customer data.');
        }

        $registration = EventProgrammeRegistration::where('event_programme_id', $eventProgramme->id)
            ->where('customer_id', $customer->effectiveCustomerId())
            ->first();

        return view('customer.event_programmes.show', compact('customer', 'eventProgramme', 'registration'));
    }

    public function save(Request $request, EventProgramme $eventProgramme)
    {
        $customer = $this->authorizeCustomerProgramme($eventProgramme);
        if (!$customer) {
            return redirect()->back()->with('error', 'Invalid customer data.');
        }

        if ($customer->isFamilyViewer()) {
            return redirect()
                ->route('customer.event-programmes.show', $eventProgramme->id)
                ->with('error', 'Family Viewer accounts have view-only access. Only the primary member can register or modify event registrations.');
        }

        if (!$eventProgramme->is_registration_open) {
            return redirect()
                ->route('customer.event-programmes.show', $eventProgramme->id)
                ->with('error', 'Registrations and modifications are locked after the confirmation deadline (' . $eventProgramme->last_confirmation_date?->format('d M Y') . '). Please contact ' . $eventProgramme->coordinator_name . ' (' . $eventProgramme->coordinator_contact . ').');
        }

        $validated = $request->validate([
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
            'payment_reference' => 'nullable|string|max:120',
            'payment_screenshot' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['status'] = 'confirmed';

        $this->registrationService->saveRegistration(
            $eventProgramme,
            $customer,
            $validated,
            $request->file('payment_screenshot'),
            false
        );

        return redirect()
            ->route('customer.event-programmes.show', $eventProgramme->id)
            ->with('success', 'Your event registration has been saved successfully.');
    }

    public function cancel(EventProgramme $eventProgramme)
    {
        $customer = $this->authorizeCustomerProgramme($eventProgramme);
        if (!$customer) {
            return redirect()->back()->with('error', 'Invalid customer data.');
        }

        if ($customer->isFamilyViewer()) {
            return redirect()
                ->route('customer.event-programmes.show', $eventProgramme->id)
                ->with('error', 'Family Viewer accounts have view-only access. Only the primary member can cancel event registrations.');
        }

        if (!$eventProgramme->is_registration_open) {
            return redirect()
                ->route('customer.event-programmes.show', $eventProgramme->id)
                ->with('error', 'Modifications are locked after the confirmation deadline. Please contact the coordinator.');
        }

        $registration = EventProgrammeRegistration::where('event_programme_id', $eventProgramme->id)
            ->where('customer_id', $customer->effectiveCustomerId())
            ->first();

        if ($registration) {
            $registration->update([
                'status' => 'cancelled',
                'updated_by_admin' => false,
            ]);
        }

        return redirect()
            ->route('customer.event-programmes.show', $eventProgramme->id)
            ->with('success', 'Your registration has been cancelled.');
    }
}
