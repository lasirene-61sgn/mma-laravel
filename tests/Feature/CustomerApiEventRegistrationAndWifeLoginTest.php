<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\CustomerPlan;
use App\Models\EventProgramme;
use App\Models\EventProgrammeRegistration;
use App\Models\FamilyMember;
use App\Models\Notification;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Services\FamilyViewerSyncService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerApiEventRegistrationAndWifeLoginTest extends TestCase
{
    use RefreshDatabase;

    private function createPrimaryAndWife(): array
    {
        $admin = Admin::create([
            'name' => 'Association Admin',
            'email' => 'assoc@example.com',
            'password' => Hash::make('secret123'),
            'company_name' => 'MMLP',
        ]);

        $primary = Customer::create([
            'admin_id' => $admin->id,
            'role' => 'primary',
            'name' => 'Rajesh Jain',
            'mobile' => '9876543210',
            'password' => Hash::make('memberpass'),
            'is_password_set' => true,
            'status' => 'active',
        ]);

        $wifeFamilyMember = FamilyMember::create([
            'customer_id' => $primary->id,
            'name' => 'Sunita Jain',
            'relationship' => 'Wife',
            'mobile' => '9876543219',
            'gender' => 'female',
            'enable_viewer_login' => true,
        ]);

        $wife = app(FamilyViewerSyncService::class)->syncForFamilyMember($primary, $wifeFamilyMember, true);
        $wife->update([
            'password' => Hash::make('wifepass'),
            'is_password_set' => true,
        ]);

        return [$admin, $primary, $wife->fresh()];
    }

    private function createProgramme(Admin $admin, array $overrides = []): EventProgramme
    {
        return EventProgramme::create(array_merge([
            'admin_id' => $admin->id,
            'name' => 'Mahavir Jayanti Programme',
            'programme_date' => Carbon::today()->addDays(10)->format('Y-m-d'),
            'venue' => 'MMLP Hall',
            'has_breakfast' => true,
            'has_lunch' => true,
            'jain_food_available' => true,
            'pre_sunset_meal_available' => true,
            'transport_mode' => 'both',
            'last_confirmation_date' => Carbon::today()->addDays(5)->format('Y-m-d'),
            'coordinator_name' => 'Coordinator',
            'coordinator_contact' => '9998887776',
            'is_paid' => true,
            'registration_fee' => 250,
            'fee_type' => 'per_person',
            'status' => 'active',
        ], $overrides));
    }

    public function test_primary_member_can_accept_with_counts_and_reject_event_programme(): void
    {
        [$admin, $primary] = $this->createPrimaryAndWife();
        $programme = $this->createProgramme($admin);
        $secondProgramme = $this->createProgramme($admin, ['name' => 'Second Programme']);

        // List programmes: member sees action flags enabled
        $listResp = $this->actingAs($primary, 'sanctum')->getJson('/api/customer/event-programmes');
        $listResp->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('is_read_only', false)
            ->assertJsonPath('data.upcoming_programmes.0.can_accept', true)
            ->assertJsonPath('data.upcoming_programmes.0.can_reject', true);

        // Accept and fill counts via /register (including enabled meals; disabled dinner/snacks forced to 0)
        $acceptResp = $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/register', [
            'status' => 'accepted',
            'adults_count' => 2,
            'children_count' => 1,
            'jain_meals_count' => 2,
            'pre_sunset_meals_count' => 1,
            'breakfast_count' => 3,
            'lunch_count' => 2,
            'dinner_count' => 2,
            'snacks_count' => 1,
            'transport_preference' => 'mmlp',
            'mmlp_transport_count' => 2,
            'payment_reference' => 'UTR12345',
            'notes' => 'Coming with parents',
        ]);

        $acceptResp->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.adults_count', 2)
            ->assertJsonPath('data.children_count', 1)
            ->assertJsonPath('data.total_members', 3)
            ->assertJsonPath('data.jain_meals_count', 2)
            ->assertJsonPath('data.regular_meals_count', 1)
            ->assertJsonPath('data.breakfast_count', 3)
            ->assertJsonPath('data.lunch_count', 2)
            ->assertJsonPath('data.dinner_count', 0)
            ->assertJsonPath('data.snacks_count', 0)
            ->assertJsonPath('data.mmlp_transport_count', 2)
            ->assertJsonPath('data.own_transport_count', 1);

        // Validation rejects breakfast_count > total_members
        $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/register', [
            'status' => 'accepted',
            'adults_count' => 1,
            'children_count' => 0,
            'breakfast_count' => 2,
            'transport_preference' => 'self',
        ])->assertStatus(422);

        // Reject directly without prior registration via /respond
        $rejectResp = $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $secondProgramme->id . '/respond', [
            'status' => 'rejected',
            'notes' => 'Out of station',
        ]);

        $rejectResp->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.total_members', 0);

        // Cancel existing confirmed registration
        $cancelResp = $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/cancel', [
            'notes' => 'Plan changed',
        ]);

        $cancelResp->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.total_members', 0);
    }

    public function test_wife_login_has_view_only_access_and_cannot_perform_actions(): void
    {
        [$admin, $primary, $wife] = $this->createPrimaryAndWife();
        $programme = $this->createProgramme($admin);

        EventProgrammeRegistration::create([
            'event_programme_id' => $programme->id,
            'customer_id' => $primary->id,
            'adults_count' => 2,
            'children_count' => 1,
            'total_members' => 3,
            'jain_meals_count' => 1,
            'regular_meals_count' => 2,
            'pre_sunset_meals_count' => 0,
            'transport_preference' => 'mmlp',
            'mmlp_transport_count' => 3,
            'own_transport_count' => 0,
            'payment_status' => 'pending',
            'payment_amount' => 750,
            'status' => 'confirmed',
        ]);

        // Wife login returns family_viewer flags & permissions
        $loginResp = $this->postJson('/api/customer/login', [
            'mobile' => '9876543219',
            'password' => 'wifepass',
        ]);
        $loginResp->assertOk()
            ->assertJsonPath('customer.is_family_viewer', true)
            ->assertJsonPath('customer.role', 'family_viewer')
            ->assertJsonPath('permissions.can_register_events', false)
            ->assertJsonPath('permissions.can_view_events', true);

        // Wife sees primary member's registration as read-only with no action flags
        $listResp = $this->actingAs($wife, 'sanctum')->getJson('/api/customer/event-programmes');
        $listResp->assertOk()
            ->assertJsonPath('is_read_only', true)
            ->assertJsonPath('data.upcoming_programmes.0.is_read_only', true)
            ->assertJsonPath('data.upcoming_programmes.0.can_register', false)
            ->assertJsonPath('data.upcoming_programmes.0.can_modify', false)
            ->assertJsonPath('data.upcoming_programmes.0.can_accept', false)
            ->assertJsonPath('data.upcoming_programmes.0.can_reject', false)
            ->assertJsonPath('data.upcoming_programmes.0.my_registration.adults_count', 2)
            ->assertJsonPath('data.upcoming_programmes.0.my_registration.status', 'confirmed');

        $showResp = $this->actingAs($wife, 'sanctum')->getJson('/api/customer/event-programmes/' . $programme->id);
        $showResp->assertOk()
            ->assertJsonPath('is_read_only', true)
            ->assertJsonPath('data.can_accept', false)
            ->assertJsonPath('data.my_registration.total_members', 3);

        // Wife cannot accept, reject, or cancel event registration
        $this->actingAs($wife, 'sanctum')
            ->postJson('/api/customer/event-programmes/' . $programme->id . '/register', [
                'status' => 'accepted',
                'adults_count' => 1,
                'children_count' => 0,
                'transport_preference' => 'self',
            ])
            ->assertStatus(403);

        $this->actingAs($wife, 'sanctum')
            ->postJson('/api/customer/event-programmes/' . $programme->id . '/respond', [
                'status' => 'rejected',
            ])
            ->assertStatus(403);

        $this->actingAs($wife, 'sanctum')
            ->postJson('/api/customer/event-programmes/' . $programme->id . '/cancel')
            ->assertStatus(403);
    }

    public function test_wife_login_consistency_on_plans_polls_notifications_and_counters(): void
    {
        [$admin, $primary, $wife] = $this->createPrimaryAndWife();
        $programme = $this->createProgramme($admin);

        CustomerPlan::create([
            'admin_id' => $admin->id,
            'customer_id' => $primary->id,
            'plan_type' => 'yearly',
            'start_date' => Carbon::today()->toDateString(),
            'next_due_date' => Carbon::today()->addYear()->toDateString(),
            'status' => 'active',
        ]);

        $poll = Poll::create([
            'admin_id' => $admin->id,
            'description' => 'Should we host evening snacks?',
            'active' => true,
        ]);

        PollResponse::create([
            'poll_id' => $poll->id,
            'customer_id' => $primary->id,
            'response' => 'yes',
        ]);

        Notification::create([
            'customer_id' => $wife->id,
            'type' => 'event_programme_added',
            'message' => 'New event registration open: ' . $programme->name,
            'related_id' => $programme->id,
            'related_type' => 'event_programme',
        ]);

        // Wife sees parent's plans & poll votes, read-only
        $this->actingAs($wife, 'sanctum')->getJson('/api/customer/plans')
            ->assertOk()
            ->assertJsonPath('is_read_only', true)
            ->assertJsonCount(1, 'data');

        $this->actingAs($wife, 'sanctum')->getJson('/api/customer/customer-plan')
            ->assertOk()
            ->assertJsonPath('is_read_only', true)
            ->assertJsonCount(1, 'data.data');

        $this->actingAs($wife, 'sanctum')->getJson('/api/customer/polls')
            ->assertOk()
            ->assertJsonPath('is_read_only', true)
            ->assertJsonPath('can_vote', false)
            ->assertJsonPath('data.0.responses.0.response', 'yes');

        $this->actingAs($wife, 'sanctum')->postJson('/api/customer/polls/' . $poll->id . '/vote', [
            'response' => 'no',
        ])->assertStatus(403);

        // Notifications include event_programme payload and dashboard counters include open_event_programmes_count
        $this->actingAs($wife, 'sanctum')->getJson('/api/customer/all-notifications')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'event_programme_added')
            ->assertJsonPath('data.0.data.id', $programme->id);

        $this->actingAs($wife, 'sanctum')->getJson('/api/customer/dashboard-counters')
            ->assertOk()
            ->assertJsonPath('counters.open_event_programmes_count', 1);
    }

    public function test_admin_customer_index_and_edit_render_both_api_uploads_and_admin_storage_images(): void
    {
        [$admin, $primary] = $this->createPrimaryAndWife();

        $primary->update([
            'image' => 'uploads/customers/api-avatar.jpg',
            'background_image' => 'uploads/customer_backgrounds/api-bg.jpg',
        ]);

        $adminUploaded = Customer::create([
            'admin_id' => $admin->id,
            'role' => 'primary',
            'name' => 'Admin Uploaded Member',
            'mobile' => '9876543299',
            'image' => 'customer_images/admin-avatar.jpg',
            'status' => 'active',
        ]);

        $indexResp = $this->actingAs($admin, 'admin')->get(route('admin.customer.index'));
        $indexResp->assertOk()
            ->assertSee('uploads/customers/api-avatar.jpg')
            ->assertDontSee('storage/uploads/customers/api-avatar.jpg')
            ->assertSee('storage/customer_images/admin-avatar.jpg');

        $editResp = $this->actingAs($admin, 'admin')->get(route('admin.customer.edit', $primary->id));
        $editResp->assertOk()
            ->assertSee('uploads/customers/api-avatar.jpg')
            ->assertDontSee('storage/uploads/customers/api-avatar.jpg')
            ->assertSee('uploads/customer_backgrounds/api-bg.jpg')
            ->assertDontSee('storage/uploads/customer_backgrounds/api-bg.jpg');
    }
}
