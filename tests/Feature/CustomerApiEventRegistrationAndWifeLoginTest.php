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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
            ->assertJsonPath('message', $primary->name . ' Event registration successfully.')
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
            ->assertJsonPath('data.own_transport_count', 1)
            ->assertJsonPath('data.payment_reference', 'UTR12345')
            ->assertJsonPath('data.payment_status', 'submitted');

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

    public function test_primary_member_can_accept_using_per_person_family_attendees_and_wife_sees_readonly(): void
    {
        [$admin, $primary, $wife] = $this->createPrimaryAndWife();

        $childMember = FamilyMember::create([
            'customer_id' => $primary->id,
            'name' => 'Aarav Jain',
            'relationship' => 'Son',
            'date_of_birth' => Carbon::today()->subYears(10)->format('Y-m-d'),
            'gender' => 'male',
        ]);

        $wifeFamilyMember = FamilyMember::where('customer_id', $primary->id)
            ->where('relationship', 'Wife')
            ->firstOrFail();

        $otherMember = Customer::create([
            'admin_id' => $admin->id,
            'role' => 'primary',
            'name' => 'Other Customer',
            'mobile' => '9888877777',
            'status' => 'active',
        ]);
        $otherFamilyMember = FamilyMember::create([
            'customer_id' => $otherMember->id,
            'name' => 'Other Family',
            'relationship' => 'Son',
        ]);

        $programme = $this->createProgramme($admin, [
            'has_breakfast' => true,
            'has_lunch' => true,
            'has_snacks' => true,
            'has_dinner' => false,
            'jain_food_available' => true,
            'pre_sunset_meal_available' => true,
            'transport_mode' => 'both',
            'transport_details' => 'Bus leaves at 7:00 AM',
            'registration_fee' => 200,
            'fee_type' => 'per_person',
        ]);

        // Show programme includes household_members (Self + Wife + Child) and transport options
        $showResp = $this->actingAs($primary, 'sanctum')->getJson('/api/customer/event-programmes/' . $programme->id);
        $showResp->assertOk()
            ->assertJsonCount(3, 'data.household_members')
            ->assertJsonPath('data.household_members.0.is_self', true)
            ->assertJsonPath('data.household_members.1.family_member_id', $wifeFamilyMember->id)
            ->assertJsonPath('data.household_members.2.person_type', 'child')
            ->assertJsonPath('data.available_options.breakfast', true)
            ->assertJsonPath('data.available_options.dinner', false)
            ->assertJsonCount(2, 'data.transport_arrangements.options');

        // Cannot submit another customer's family_member_id
        $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/respond', [
            'status' => 'accepted',
            'attendees' => [
                ['family_member_id' => $otherFamilyMember->id, 'attending' => true],
            ],
        ])->assertStatus(422);

        // Primary member accepts for Self + Child (leaving Wife not attending)
        $acceptResp = $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/respond', [
            'status' => 'accepted',
            'attendees' => [
                [
                    'is_self' => true,
                    'attending' => true,
                    'breakfast' => true,
                    'lunch' => true,
                    'snacks' => false,
                    'dinner' => true, // programme has_dinner = false -> forced false
                    'jain_food' => true,
                    'pre_sunset_meal' => false,
                    'transport_preference' => 'mmlp',
                ],
                [
                    'family_member_id' => $wifeFamilyMember->id,
                    'attending' => false,
                ],
                [
                    'family_member_id' => $childMember->id,
                    'attending' => true,
                    'breakfast' => true,
                    'lunch' => true,
                    'snacks' => true,
                    'jain_food' => false,
                    'pre_sunset_meal' => true,
                    'transport_preference' => 'self',
                ],
            ],
            'notes' => 'Two attending',
        ]);

        $acceptResp->assertOk()
            ->assertJsonPath('data.adults_count', 1)
            ->assertJsonPath('data.children_count', 1)
            ->assertJsonPath('data.total_members', 2)
            ->assertJsonPath('data.breakfast_count', 2)
            ->assertJsonPath('data.lunch_count', 2)
            ->assertJsonPath('data.snacks_count', 1)
            ->assertJsonPath('data.dinner_count', 0)
            ->assertJsonPath('data.jain_meals_count', 1)
            ->assertJsonPath('data.regular_meals_count', 1)
            ->assertJsonPath('data.pre_sunset_meals_count', 1)
            ->assertJsonPath('data.mmlp_transport_count', 1)
            ->assertJsonPath('data.own_transport_count', 1)
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.payment_amount', '400.00')
            ->assertJsonCount(2, 'data.members');

        // Primary member updates payment_reference, screenshot, and notes via /payment endpoint
        Storage::fake('public');
        $screenshot = UploadedFile::fake()->image('receipt.jpg');

        $paymentUpdateResp = $this->actingAs($primary, 'sanctum')->post('/api/customer/event-programmes/' . $programme->id . '/payment', [
            'payment_reference' => 'UTR123456789',
            'notes' => 'Family attending',
            'payment_screenshot' => $screenshot,
        ], ['Accept' => 'application/json']);

        $paymentUpdateResp->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.payment_reference', 'UTR123456789')
            ->assertJsonPath('data.notes', 'Family attending')
            ->assertJsonPath('data.payment_status', 'submitted')
            ->assertJsonPath('data.total_members', 2)
            ->assertJsonCount(2, 'data.members');

        // Primary member GET sees payment details & can_update_payment = true
        $primaryShowAfterPayment = $this->actingAs($primary, 'sanctum')->getJson('/api/customer/event-programmes/' . $programme->id);
        $primaryShowAfterPayment->assertOk()
            ->assertJsonPath('data.payment_reference', 'UTR123456789')
            ->assertJsonPath('data.notes', 'Family attending')
            ->assertJsonPath('data.payment.status', 'submitted')
            ->assertJsonPath('data.payment.payment_reference', 'UTR123456789')
            ->assertJsonPath('data.payment.amount_due', '400.00')
            ->assertJsonPath('data.payment.can_update_payment', true);

        // Wife sees saved household selections, payment_reference, and notes as read-only
        $wifeShow = $this->actingAs($wife, 'sanctum')->getJson('/api/customer/event-programmes/' . $programme->id);
        $wifeShow->assertOk()
            ->assertJsonPath('is_read_only', true)
            ->assertJsonPath('data.can_accept', false)
            ->assertJsonPath('data.payment.can_update_payment', false)
            ->assertJsonPath('data.payment_reference', 'UTR123456789')
            ->assertJsonPath('data.notes', 'Family attending')
            ->assertJsonPath('data.household_members.0.attending', true)
            ->assertJsonPath('data.household_members.0.jain_food', true)
            ->assertJsonPath('data.household_members.1.attending', false)
            ->assertJsonPath('data.household_members.2.attending', true)
            ->assertJsonPath('data.household_members.2.pre_sunset_meal', true)
            ->assertJsonCount(2, 'data.my_registration.members');

        // Wife cannot submit attendees or update payment
        $this->actingAs($wife, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/respond', [
            'status' => 'accepted',
            'attendees' => [['is_self' => true, 'attending' => true]],
        ])->assertStatus(403);

        $this->actingAs($wife, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/payment', [
            'payment_reference' => 'WIFEUTR999',
            'notes' => 'Wife update',
        ])->assertStatus(403);

        // Admin registrations and reports pages show the family count, attendee details, and meal names
        $this->actingAs($admin, 'admin')
            ->get(route('admin.event-programmes.registrations', $programme->id))
            ->assertOk()
            ->assertSee('Aarav Jain');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.event-programmes.reports', $programme->id))
            ->assertOk()
            ->assertSee('Total Family: 3')
            ->assertSee('Attending: 2 (1A / 1C)')
            ->assertSee('Not Attending: 1')
            ->assertSee('Rajesh Jain')
            ->assertSee('Aarav Jain')
            ->assertSee('Breakfast, Lunch, Jain Food')
            ->assertSee('Breakfast, Lunch, Snacks, Regular Food, Pre-Sunset')
            ->assertSee('Provided by MMLP')
            ->assertSee('Self-arranged by Members')
            ->assertSee('Ref: UTR123456789')
            ->assertSee('Note: Family attending');

        // Reject clears attendee member rows
        $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $programme->id . '/respond', [
            'status' => 'rejected',
        ])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonCount(0, 'data.members');
    }

    public function test_admin_can_add_custom_transport_options_and_api_returns_and_saves_them(): void
    {
        [$admin, $primary] = $this->createPrimaryAndWife();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.event-programmes.create'))
            ->assertOk()
            ->assertSee('Custom Transport Arrangements')
            ->assertSee('+ Add New');

        $storeResp = $this->actingAs($admin, 'admin')->post(route('admin.event-programmes.store'), [
            'name' => 'Yatra with Custom Buses',
            'programme_date' => Carbon::today()->addDays(15)->format('Y-m-d'),
            'venue' => 'Palitana',
            'last_confirmation_date' => Carbon::today()->addDays(10)->format('Y-m-d'),
            'has_lunch' => '1',
            'transport_mode' => 'both',
            'coordinator_name' => 'Coord Jain',
            'coordinator_contact' => '9998887771',
            'transport_options' => [
                ['label' => 'AC Bus - Dadar', 'mode' => 'mmlp', 'details' => '7:00 AM'],
                ['label' => 'AC Bus - Borivali', 'mode' => 'mmlp', 'details' => '6:30 AM'],
            ],
            'status' => 'active',
        ]);
        $storeResp->assertRedirect(route('admin.event-programmes.index'));

        $customProgramme = EventProgramme::where('name', 'Yatra with Custom Buses')->firstOrFail();

        // API GET returns custom buses + fallback Self option (total 3 choices)
        $showResp = $this->actingAs($primary, 'sanctum')
            ->getJson('/api/customer/event-programmes/' . $customProgramme->id);

        $showResp->assertOk()
            ->assertJsonPath('data.household_members.0.id', $primary->id)
            ->assertJsonPath('data.household_members.0.mobile', $primary->mobile)
            ->assertJsonPath('data.household_members.1.id', $wifeMemberId = FamilyMember::where('customer_id', $primary->id)->where('relationship', 'Wife')->value('id'))
            ->assertJsonCount(3, 'data.transport_arrangements.options')
            ->assertJsonPath('data.transport_arrangements.options.0.key', 'ac_bus_dadar')
            ->assertJsonPath('data.transport_arrangements.options.0.label', 'AC Bus - Dadar')
            ->assertJsonPath('data.transport_arrangements.options.1.key', 'ac_bus_borivali')
            ->assertJsonPath('data.available_options.transport_choices.2.key', 'self');

        // Member registers choosing ac_bus_dadar via transport_option_key and family member with id + name + mobile
        $wifeMember = FamilyMember::findOrFail($wifeMemberId);

        $acceptResp = $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $customProgramme->id . '/respond', [
            'status' => 'accepted',
            'attendees' => [
                [
                    'id' => $primary->id,
                    'is_self' => true,
                    'attending' => true,
                    'lunch' => true,
                    'transport_option_key' => 'ac_bus_dadar',
                ],
                [
                    'id' => $wifeMember->id,
                    'name' => $wifeMember->name,
                    'mobile' => $wifeMember->mobile,
                    'attending' => true,
                    'lunch' => true,
                    'transport_option_key' => 'self',
                ],
            ],
        ]);

        $acceptResp->assertOk()
            ->assertJsonPath('message', $primary->name . ' Event registration successfully.')
            ->assertJsonPath('data.total_members', 2)
            ->assertJsonPath('data.mmlp_transport_count', 1)
            ->assertJsonPath('data.own_transport_count', 1)
            ->assertJsonPath('data.members.0.transport_preference', 'mmlp')
            ->assertJsonPath('data.members.0.transport_option_key', 'ac_bus_dadar')
            ->assertJsonPath('data.members.1.family_member_id', $wifeMember->id);

        // Second edit before last_confirmation_date returns the updated message
        $updateResp = $this->actingAs($primary, 'sanctum')->postJson('/api/customer/event-programmes/' . $customProgramme->id . '/respond', [
            'status' => 'accepted',
            'attendees' => [
                [
                    'id' => $primary->id,
                    'is_self' => true,
                    'attending' => true,
                    'lunch' => true,
                    'transport_option_key' => 'ac_bus_dadar',
                ],
            ],
        ]);

        $updateResp->assertOk()
            ->assertJsonPath('message', $primary->name . ' Event registration updated successfully.')
            ->assertJsonPath('data.total_members', 1);

        // Reports page shows custom transport option label
        $this->actingAs($admin, 'admin')
            ->get(route('admin.event-programmes.reports', $customProgramme->id))
            ->assertOk()
            ->assertSee('AC Bus - Dadar');
    }

    public function test_event_programmes_api_returns_registration_stage_based_on_confirmation_date(): void
    {
        [$admin, $primary] = $this->createPrimaryAndWife();

        $openProgramme = $this->createProgramme($admin, [
            'name' => 'Open Event',
            'programme_date' => Carbon::today()->addDays(10)->format('Y-m-d'),
            'last_confirmation_date' => Carbon::today()->addDays(5)->format('Y-m-d'),
        ]);

        $closedUpcomingProgramme = $this->createProgramme($admin, [
            'name' => 'Closed Upcoming Event',
            'programme_date' => Carbon::today()->addDays(5)->format('Y-m-d'),
            'last_confirmation_date' => Carbon::yesterday()->format('Y-m-d'),
        ]);

        $endedProgramme = $this->createProgramme($admin, [
            'name' => 'Ended Event',
            'programme_date' => Carbon::yesterday()->format('Y-m-d'),
            'last_confirmation_date' => Carbon::today()->subDays(3)->format('Y-m-d'),
        ]);

        $resp = $this->actingAs($primary, 'sanctum')->getJson('/api/customer/event-programmes');

        $resp->assertOk()
            ->assertJsonPath('data.upcoming_programmes.0.id', $closedUpcomingProgramme->id)
            ->assertJsonPath('data.upcoming_programmes.0.is_registration_open', false)
            ->assertJsonPath('data.upcoming_programmes.0.registration_stage', 'Event Has Ended')
            ->assertJsonPath('data.upcoming_programmes.1.id', $openProgramme->id)
            ->assertJsonPath('data.upcoming_programmes.1.is_registration_open', true)
            ->assertJsonPath('data.upcoming_programmes.1.registration_stage', 'Registration Open')
            ->assertJsonPath('data.past_programmes.0.id', $endedProgramme->id)
            ->assertJsonPath('data.past_programmes.0.is_registration_open', false)
            ->assertJsonPath('data.past_programmes.0.registration_stage', 'Event Has Ended');
    }
}
