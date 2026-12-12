<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\FamilyMember;
use App\Models\GreetingTemplate;
use App\Models\Notification;
use App\Models\Staff;
use App\Services\FamilyViewerSyncService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GreetingTemplateAndWishApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedMembersAndAdmin(): array
    {
        $admin = Admin::create([
            'name' => 'Samaj Admin',
            'email' => 'admin-wish@example.com',
            'password' => Hash::make('password'),
            'company_name' => 'MMLP',
        ]);

        $today = Carbon::now();

        $sender = Customer::create([
            'admin_id' => $admin->id,
            'role' => 'primary',
            'name' => 'Suresh Mehta',
            'mobile' => '9876500001',
            'password' => Hash::make('secret'),
            'is_password_set' => true,
            'status' => 'active',
        ]);

        $wifeRecord = FamilyMember::create([
            'customer_id' => $sender->id,
            'name' => 'Kavita Mehta',
            'relationship' => 'Wife',
            'mobile' => '9876500009',
            'enable_viewer_login' => true,
        ]);
        $wifeViewer = app(FamilyViewerSyncService::class)->syncForFamilyMember($sender, $wifeRecord, true);

        $birthdayMember = Customer::create([
            'admin_id' => $admin->id,
            'role' => 'primary',
            'name' => 'Ramesh Bhandari',
            'mobile' => '9876500002',
            'date_of_birth' => Carbon::create(1990, $today->month, $today->day)->format('Y-m-d'),
            'status' => 'active',
        ]);

        $anniversaryMember = Customer::create([
            'admin_id' => $admin->id,
            'role' => 'primary',
            'name' => 'Mahesh Kothari',
            'mobile' => '9876500003',
            'anniversary_date' => Carbon::create(2015, $today->month, $today->day)->format('Y-m-d'),
            'status' => 'active',
        ]);

        return [$admin, $sender, $wifeViewer, $birthdayMember, $anniversaryMember];
    }

    public function test_admin_can_create_edit_and_preview_birthday_and_anniversary_templates(): void
    {
        [$admin, $sender, $wifeViewer, $birthdayMember, $anniversaryMember] = $this->seedMembersAndAdmin();

        // Create Birthday Template
        $this->actingAs($admin, 'admin')
            ->post(route('admin.greeting-templates.store'), [
                'type' => 'birthday',
                'title' => 'Birthday Blessing',
                'message' => 'Happy Birthday {name}! Wishing you joy and good health.',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.greeting-templates.index'));

        // Create Anniversary Template
        $this->actingAs($admin, 'admin')
            ->post(route('admin.greeting-templates.store'), [
                'type' => 'anniversary',
                'title' => 'Anniversary Wish',
                'message' => 'Happy Anniversary {name}! May you stay blessed together.',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.greeting-templates.index'));

        $birthdayTpl = GreetingTemplate::where('type', 'birthday')->firstOrFail();

        // Edit Birthday Template
        $this->actingAs($admin, 'admin')
            ->put(route('admin.greeting-templates.update', $birthdayTpl->id), [
                'type' => 'birthday',
                'title' => 'Updated Birthday Wish',
                'message' => 'Warm Birthday Wishes to {name} on {date}!',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.greeting-templates.index'));

        // Index shows updated template & today's celebrants with rendered names
        $indexResp = $this->actingAs($admin, 'admin')
            ->get(route('admin.greeting-templates.index'));

        $indexResp->assertOk()
            ->assertSee('Updated Birthday Wish')
            ->assertSee('Ramesh Bhandari')
            ->assertSee('Mahesh Kothari')
            ->assertSee('Warm Birthday Wishes to Ramesh Bhandari')
            ->assertSee('Happy Anniversary Mahesh Kothari! May you stay blessed together.');
    }

    public function test_api_returns_templates_with_today_names_and_supports_template_or_custom_wishes(): void
    {
        [$admin, $sender, $wifeViewer, $birthdayMember, $anniversaryMember] = $this->seedMembersAndAdmin();

        $birthdayTpl = GreetingTemplate::create([
            'admin_id' => $admin->id,
            'type' => 'birthday',
            'title' => 'Standard Birthday',
            'message' => 'Happy Birthday {name}! Stay healthy and happy.',
            'status' => 'active',
        ]);

        $anniversaryTpl = GreetingTemplate::create([
            'admin_id' => $admin->id,
            'type' => 'anniversary',
            'title' => 'Standard Anniversary',
            'message' => 'Happy Anniversary {name}! Wishing lifelong happiness.',
            'status' => 'active',
        ]);

        // GET /api/customer/greeting-templates includes templates + today celebrants with personalized messages
        $tplResp = $this->actingAs($sender, 'sanctum')
            ->getJson('/api/customer/greeting-templates');

        $tplResp->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('is_read_only', false)
            ->assertJsonPath('can_send_wish', true)
            ->assertJsonCount(2, 'data.templates')
            ->assertJsonCount(1, 'data.today_birthdays')
            ->assertJsonCount(1, 'data.today_anniversaries')
            ->assertJsonPath('data.today_birthdays.0.name', 'Ramesh Bhandari')
            ->assertJsonPath(
                'data.today_birthdays.0.rendered_templates.0.rendered_message',
                'Happy Birthday Ramesh Bhandari! Stay healthy and happy.'
            )
            ->assertJsonPath('data.today_anniversaries.0.name', 'Mahesh Kothari')
            ->assertJsonPath(
                'data.today_anniversaries.0.rendered_templates.0.rendered_message',
                'Happy Anniversary Mahesh Kothari! Wishing lifelong happiness.'
            );

        // Existing /today-birthdays and /today-anniversaries also carry rendered templates
        $this->actingAs($sender, 'sanctum')
            ->getJson('/api/customer/today-birthdays')
            ->assertOk()
            ->assertJsonPath('today_count', 1)
            ->assertJsonPath('templates.0.id', $birthdayTpl->id);

        $this->actingAs($sender, 'sanctum')
            ->getJson('/api/customer/today-anniversaries')
            ->assertOk()
            ->assertJsonPath('today_count', 1)
            ->assertJsonPath('templates.0.id', $anniversaryTpl->id);

        // Send wish using Admin template
        $sendTplResp = $this->actingAs($sender, 'sanctum')->postJson('/api/customer/greeting-wishes/send', [
            'recipient_customer_id' => $birthdayMember->id,
            'type' => 'birthday',
            'template_id' => $birthdayTpl->id,
        ]);

        $sendTplResp->assertOk()
            ->assertJsonPath('data.recipient_name', 'Ramesh Bhandari')
            ->assertJsonPath('data.rendered_message', 'Happy Birthday Ramesh Bhandari! Stay healthy and happy.');

        // Send custom wish without {name} placeholder -> still includes today's celebrant name
        $sendCustomResp = $this->actingAs($sender, 'sanctum')->postJson('/api/customer/greeting-wishes/send', [
            'recipient_customer_id' => $anniversaryMember->id,
            'type' => 'custom',
            'custom_message' => 'Heartiest congratulations from all of us!',
        ]);

        $sendCustomResp->assertOk()
            ->assertJsonPath('data.recipient_name', 'Mahesh Kothari')
            ->assertJsonPath('data.rendered_message', 'Dear Mahesh Kothari, Heartiest congratulations from all of us!');

        $this->assertDatabaseHas('notifications', [
            'customer_id' => $birthdayMember->id,
            'type' => 'birthday_wish',
        ]);
        $this->assertDatabaseHas('notifications', [
            'customer_id' => $anniversaryMember->id,
            'type' => 'custom_wish',
        ]);

        // Wife (family_viewer) can read templates but cannot send wishes
        $this->actingAs($wifeViewer, 'sanctum')
            ->getJson('/api/customer/greeting-templates')
            ->assertOk()
            ->assertJsonPath('is_read_only', true)
            ->assertJsonPath('can_send_wish', false);

        $this->actingAs($wifeViewer, 'sanctum')
            ->postJson('/api/customer/greeting-wishes/send', [
                'recipient_customer_id' => $birthdayMember->id,
                'type' => 'birthday',
                'custom_message' => 'Happy Birthday {name}',
            ])
            ->assertStatus(403);

        // Frontend member-specific endpoints: GET and POST /api/customer/greeting-templates/{memberId}
        $memberTemplatesResp = $this->actingAs($sender, 'sanctum')
            ->getJson('/api/customer/greeting-templates/' . $birthdayMember->id . '?type=birthday');

        $memberTemplatesResp->assertOk()
            ->assertJsonPath('data.member.id', $birthdayMember->id)
            ->assertJsonPath('data.member.name', 'Ramesh Bhandari')
            ->assertJsonPath('data.member.is_birthday_today', true)
            ->assertJsonCount(1, 'data.templates')
            ->assertJsonPath(
                'data.templates.0.rendered_message',
                'Happy Birthday Ramesh Bhandari! Stay healthy and happy.'
            );

        // Frontend POST /api/customer/greeting-templates/{memberId} with custom name & message (omitting type)
        $memberSendResp = $this->actingAs($sender, 'sanctum')
            ->postJson('/api/customer/greeting-templates/' . $birthdayMember->id, [
                'name' => 'Ramesh Ji',
                'message' => 'Best wishes to {name} for a bright future!',
            ]);

        $memberSendResp->assertOk()
            ->assertJsonPath('data.recipient_customer_id', $birthdayMember->id)
            ->assertJsonPath('data.recipient_name', 'Ramesh Ji')
            ->assertJsonPath('data.type', 'custom')
            ->assertJsonPath('data.rendered_message', 'Best wishes to Ramesh Ji for a bright future!');

        // Wife blocked on POST /api/customer/greeting-templates/{memberId}
        $this->actingAs($wifeViewer, 'sanctum')
            ->postJson('/api/customer/greeting-templates/' . $birthdayMember->id, [
                'template_id' => $birthdayTpl->id,
            ])
            ->assertStatus(403);
    }

    public function test_staff_permission_controls_greeting_template_access(): void
    {
        [$admin] = $this->seedMembersAndAdmin();

        $this->actingAs($admin, 'admin')->post(route('admin.staff.store'), [
            'name' => 'Template Viewer Staff',
            'email' => 'tplstaff@example.com',
            'number' => '9876500099',
            'password' => 'pass123',
            'permissions' => [
                'greeting_templates' => ['view' => '1'],
            ],
        ])->assertRedirect(route('admin.staff.index'));

        $staff = Staff::where('email', 'tplstaff@example.com')->firstOrFail();
        Auth::guard('admin')->logout();

        $this->actingAs($staff, 'staff')
            ->get(route('admin.greeting-templates.index'))
            ->assertOk();

        $this->actingAs($staff, 'staff')
            ->get(route('admin.greeting-templates.create'))
            ->assertStatus(403);
    }
}
