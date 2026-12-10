<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\EventProgramme;
use App\Models\EventProgrammeRegistration;
use App\Services\EventProgrammeRegistrationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EventProgrammeRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminAndCustomers(): array
    {
        $admin = Admin::create([
            'name' => 'Test Committee',
            'email' => 'committee@example.com',
            'password' => Hash::make('password'),
            'company_name' => 'MMLP',
        ]);

        $customer1 = Customer::create([
            'admin_id' => $admin->id,
            'name' => 'Family One',
            'mobile' => '9876543210',
            'password' => Hash::make('secret'),
            'is_password_set' => true,
        ]);

        $customer2 = Customer::create([
            'admin_id' => $admin->id,
            'name' => 'Family Two',
            'mobile' => '9876543211',
            'password' => Hash::make('secret'),
            'is_password_set' => true,
        ]);

        return [$admin, $customer1, $customer2];
    }

    public function test_admin_can_create_programme_and_view_reports(): void
    {
        [$admin, $customer1, $customer2] = $this->createAdminAndCustomers();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.event-programmes.store'), [
            'name' => 'Annual MMLP Sammelan',
            'programme_date' => Carbon::today()->addDays(10)->format('Y-m-d'),
            'venue' => 'MMLP Bhavan',
            'arrival_at' => Carbon::today()->addDays(10)->setTime(8, 30)->format('Y-m-d\TH:i'),
            'departure_at' => Carbon::today()->addDays(10)->setTime(20, 0)->format('Y-m-d\TH:i'),
            'schedule' => 'Morning welcome and lunch',
            'has_breakfast' => '1',
            'has_lunch' => '1',
            'jain_food_available' => '1',
            'pre_sunset_meal_available' => '1',
            'transport_mode' => 'both',
            'last_confirmation_date' => Carbon::today()->addDays(5)->format('Y-m-d'),
            'cancellation_policy' => 'Full refund before closing date.',
            'coordinator_name' => 'Ramesh Jain',
            'coordinator_contact' => '9998887776',
            'is_paid' => '1',
            'registration_fee' => '500',
            'fee_type' => 'per_person',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.event-programmes.index'));

        $programme = EventProgramme::firstOrFail();
        $this->assertTrue($programme->has_breakfast);
        $this->assertTrue($programme->jain_food_available);
        $this->assertTrue($programme->is_paid);

        // Register two families via service
        $service = app(EventProgrammeRegistrationService::class);
        $service->saveRegistration($programme, $customer1, [
            'adults_count' => 2,
            'children_count' => 1,
            'jain_meals_count' => 1,
            'pre_sunset_meals_count' => 2,
            'transport_preference' => 'mmlp',
            'mmlp_transport_count' => 2,
        ]);

        $service->saveRegistration($programme, $customer2, [
            'adults_count' => 2,
            'children_count' => 0,
            'jain_meals_count' => 2,
            'pre_sunset_meals_count' => 1,
            'transport_preference' => 'self',
        ]);

        $summary = $service->getReportSummary($programme);

        $this->assertSame(2, $summary['total_families']);
        $this->assertSame(4, $summary['total_adults']);
        $this->assertSame(1, $summary['total_children']);
        $this->assertSame(5, $summary['total_members']);
        $this->assertSame(3, $summary['jain_meals_required']);
        $this->assertSame(2, $summary['regular_meals_required']);
        $this->assertSame(3, $summary['pre_sunset_meals_required']);
        $this->assertSame(2, $summary['mmlp_transport_members']);
        $this->assertSame(3, $summary['own_transport_members']);
        $this->assertSame(2, $summary['pending_payments_count']);

        $reportResponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.event-programmes.reports', $programme->id));
        $reportResponse->assertOk();
        $reportResponse->assertSee('Annual MMLP Sammelan');
        $reportResponse->assertSee('Family One');
    }

    public function test_member_locked_after_closing_date_but_admin_can_still_edit(): void
    {
        [$admin, $customer1] = $this->createAdminAndCustomers();

        $programme = EventProgramme::create([
            'admin_id' => $admin->id,
            'name' => 'Closed Event',
            'programme_date' => Carbon::today()->addDays(2)->format('Y-m-d'),
            'venue' => 'Hall A',
            'last_confirmation_date' => Carbon::yesterday()->format('Y-m-d'),
            'transport_mode' => 'both',
            'coordinator_name' => 'Coord',
            'coordinator_contact' => '9999999999',
            'status' => 'active',
        ]);

        // Customer web should block registration after closing date
        $webResp = $this->actingAs($customer1, 'customer')
            ->post(route('customer.event-programmes.save', $programme->id), [
                'adults_count' => 2,
                'children_count' => 0,
                'transport_preference' => 'self',
            ]);
        $webResp->assertRedirect(route('customer.event-programmes.show', $programme->id));
        $webResp->assertSessionHas('error');
        $this->assertSame(0, EventProgrammeRegistration::count());

        // Customer API should return 403 after closing date
        $apiResp = $this->actingAs($customer1, 'sanctum')
            ->postJson('/api/customer/event-programmes/' . $programme->id . '/register', [
                'adults_count' => 2,
                'children_count' => 0,
                'transport_preference' => 'self',
            ]);
        $apiResp->assertStatus(403);

        // Admin can still register/edit directly
        $adminResp = $this->actingAs($admin, 'admin')
            ->post(route('admin.event-programmes.registrations.store', $programme->id), [
                'customer_id' => $customer1->id,
                'adults_count' => 2,
                'children_count' => 1,
                'transport_preference' => 'mmlp',
                'mmlp_transport_count' => 3,
                'status' => 'confirmed',
            ]);
        $adminResp->assertRedirect(route('admin.event-programmes.registrations', $programme->id));
        $this->assertSame(1, EventProgrammeRegistration::count());
    }

    public function test_validation_rejects_meal_counts_exceeding_total_members(): void
    {
        [$admin, $customer1] = $this->createAdminAndCustomers();

        $programme = EventProgramme::create([
            'admin_id' => $admin->id,
            'name' => 'Food Validation Event',
            'programme_date' => Carbon::today()->addDays(5)->format('Y-m-d'),
            'venue' => 'Hall B',
            'last_confirmation_date' => Carbon::today()->addDays(3)->format('Y-m-d'),
            'jain_food_available' => true,
            'transport_mode' => 'both',
            'coordinator_name' => 'Coord',
            'coordinator_contact' => '9999999999',
            'status' => 'active',
        ]);

        $this->expectException(ValidationException::class);

        app(EventProgrammeRegistrationService::class)->saveRegistration($programme, $customer1, [
            'adults_count' => 1,
            'children_count' => 1,
            'jain_meals_count' => 3,
            'transport_preference' => 'self',
        ]);
    }
}
