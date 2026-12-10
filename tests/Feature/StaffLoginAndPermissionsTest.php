<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Notice;
use App\Models\Staff;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffLoginAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin@example.com'): Admin
    {
        return Admin::create([
            'name' => 'Main Admin',
            'email' => $email,
            'password' => Hash::make('password123'),
            'company_name' => 'Test Association',
        ]);
    }

    public function test_admin_can_create_and_update_staff_with_granular_permissions(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.staff.store'), [
            'name' => 'Ramesh Staff',
            'email' => 'ramesh@example.com',
            'number' => '9876500001',
            'password' => 'secret123',
            'permissions' => [
                'notice' => ['view' => '1', 'edit' => '1'],
                'village' => ['create' => '1'],
            ],
        ]);

        $response->assertRedirect(route('admin.staff.index'));

        $staff = Staff::where('email', 'ramesh@example.com')->firstOrFail();
        $this->assertSame($admin->id, $staff->admin_id);
        $this->assertTrue(Hash::check('secret123', $staff->password));
        $this->assertTrue($staff->hasModulePermission('notice', 'view'));
        $this->assertFalse($staff->hasModulePermission('notice', 'create'));
        $this->assertTrue($staff->hasModulePermission('notice', 'edit'));
        $this->assertTrue($staff->hasModulePermission('village', 'view'));
        $this->assertTrue($staff->hasModulePermission('village', 'create'));
        $this->assertFalse($staff->hasModulePermission('village', 'edit'));
        $this->assertFalse($staff->hasModulePermission('village', 'delete'));

        // Update staff password and permissions
        $updateResponse = $this->actingAs($admin, 'admin')->put(route('admin.staff.update', $staff), [
            'name' => 'Ramesh Updated',
            'email' => 'ramesh@example.com',
            'number' => '9876500001',
            'password' => 'newpass123',
            'permissions' => [
                'notice' => ['view' => '1'],
            ],
        ]);

        $updateResponse->assertRedirect(route('admin.staff.index'));
        $staff->refresh();
        $this->assertSame('Ramesh Updated', $staff->name);
        $this->assertTrue(Hash::check('newpass123', $staff->password));
        $this->assertTrue($staff->hasModulePermission('notice', 'view'));
        $this->assertFalse($staff->hasModulePermission('notice', 'edit'));
        $this->assertFalse($staff->hasModulePermission('village', 'view'));
    }

    public function test_staff_can_login_with_email_or_phone_and_logout(): void
    {
        $admin = $this->createAdmin();
        $staff = Staff::create([
            'admin_id' => $admin->id,
            'name' => 'Staff User',
            'email' => 'staff@example.com',
            'number' => '9988776655',
            'password' => Hash::make('staffpass'),
            'sidebar_permissions' => ['notice'],
            'module_permissions' => [
                'notice' => ['view' => true, 'create' => false, 'edit' => false],
            ],
        ]);

        // Wrong password fails
        $this->post(route('staff.login.post'), [
            'login' => 'staff@example.com',
            'password' => 'wrongpass',
        ])->assertSessionHasErrors('login');

        // Login with email
        $this->post(route('staff.login.post'), [
            'login' => 'staff@example.com',
            'password' => 'staffpass',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($staff, 'staff');

        // Logout redirects to /staff/login
        $this->post(route('staff.logout'))->assertRedirect(route('staff.login'));
        $this->assertGuest('staff');

        // Login with phone number
        $this->post(route('staff.login.post'), [
            'login' => '9988776655',
            'password' => 'staffpass',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($staff, 'staff');
    }

    public function test_staff_dashboard_shows_assigned_permissions_and_enforces_view_create_edit_and_no_delete(): void
    {
        $admin = $this->createAdmin('owner@example.com');
        $otherAdmin = $this->createAdmin('other@example.com');

        $notice = Notice::create([
            'admin_id' => $admin->id,
            'name' => 'Own Notice',
            'description' => 'Details',
            'status' => 'active',
        ]);

        $otherNotice = Notice::create([
            'admin_id' => $otherAdmin->id,
            'name' => 'Other Admin Notice',
            'description' => 'Secret',
            'status' => 'active',
        ]);

        $village = Village::create([
            'admin_id' => $admin->id,
            'name' => 'Test Village',
            'status' => 'active',
        ]);

        $staff = Staff::create([
            'admin_id' => $admin->id,
            'name' => 'Restricted Staff',
            'email' => 'restricted@example.com',
            'password' => Hash::make('secret123'),
            'sidebar_permissions' => ['notice', 'village'],
            'module_permissions' => [
                'notice' => ['view' => true, 'create' => false, 'edit' => true],
                'village' => ['view' => true, 'create' => true, 'edit' => false],
            ],
        ]);

        // Dashboard shows assigned permissions without stats (since dashboard view is not granted)
        $dashboard = $this->actingAs($staff, 'staff')->get(route('admin.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Restricted Staff');
        $dashboard->assertSee('Notice');
        $dashboard->assertSee('Village');
        $dashboard->assertDontSee('Recently Added Customers');

        // Notice: view & edit allowed, create & delete forbidden
        $noticeIndex = $this->actingAs($staff, 'staff')->get(route('admin.notice.index'));
        $noticeIndex->assertOk();
        $noticeIndex->assertSee('Own Notice');
        $noticeIndex->assertDontSee('Other Admin Notice');
        $noticeIndex->assertDontSee(route('admin.notice.create'));
        $noticeIndex->assertSee(route('admin.notice.edit', $notice->id));
        $noticeIndex->assertDontSee('value="DELETE"', false);

        $this->actingAs($staff, 'staff')->get(route('admin.notice.create'))->assertForbidden();
        $this->actingAs($staff, 'staff')->post(route('admin.notice.store'), [
            'name' => 'Blocked Notice',
            'status' => 'active',
        ])->assertForbidden();

        $this->actingAs($staff, 'staff')->get(route('admin.notice.edit', $notice))->assertOk();
        $this->actingAs($staff, 'staff')->put(route('admin.notice.update', $notice), [
            'name' => 'Updated By Staff',
            'description' => 'Updated desc',
            'status' => 'active',
        ])->assertRedirect(route('admin.notice.index'));
        $this->assertDatabaseHas('notices', ['id' => $notice->id, 'name' => 'Updated By Staff']);

        // Cannot edit another admin's notice
        $this->actingAs($staff, 'staff')->get(route('admin.notice.edit', $otherNotice))->assertForbidden();

        // Cannot delete own admin's notice
        $this->actingAs($staff, 'staff')->delete(route('admin.notice.destroy', $notice))->assertForbidden();

        // Village: view & create allowed, edit & delete forbidden
        $villageIndex = $this->actingAs($staff, 'staff')->get(route('admin.village.index'));
        $villageIndex->assertOk();
        $villageIndex->assertSee(route('admin.village.create'));
        $villageIndex->assertDontSee(route('admin.village.edit', $village->id));
        $villageIndex->assertDontSee('value="DELETE"', false);

        $this->actingAs($staff, 'staff')->get(route('admin.village.create'))->assertOk();
        $this->actingAs($staff, 'staff')->post(route('admin.village.store'), [
            'name' => 'Staff Created Village',
            'status' => 'active',
        ])->assertRedirect(route('admin.village.index'));
        $this->assertDatabaseHas('villages', [
            'admin_id' => $admin->id,
            'name' => 'Staff Created Village',
        ]);

        $this->actingAs($staff, 'staff')->get(route('admin.village.edit', $village))->assertForbidden();
        $this->actingAs($staff, 'staff')->delete(route('admin.village.destroy', $village))->assertForbidden();

        // Unpermitted module & staff management are forbidden
        $this->actingAs($staff, 'staff')->get(route('admin.banner.index'))->assertForbidden();
        $this->actingAs($staff, 'staff')->get(route('admin.staff.index'))->assertForbidden();
    }

    public function test_staff_can_view_customers_and_about_us_with_view_only_permissions(): void
    {
        $admin = $this->createAdmin('custadmin@example.com');

        Customer::create([
            'admin_id' => $admin->id,
            'name' => 'Member Alpha',
            'mobile' => '9123456789',
            'status' => 'active',
        ]);

        $staff = Staff::create([
            'admin_id' => $admin->id,
            'name' => 'View Only Staff',
            'email' => 'viewer@example.com',
            'password' => Hash::make('secret123'),
            'sidebar_permissions' => ['customer', 'about_us'],
            'module_permissions' => [
                'customer' => ['view' => true, 'create' => false, 'edit' => false],
                'about_us' => ['view' => true, 'create' => false, 'edit' => false],
            ],
        ]);

        $customerRes = $this->actingAs($staff, 'staff')->get(route('admin.customer.index'));
        $customerRes->assertOk();
        $customerRes->assertSee('Member Alpha');
        $customerRes->assertDontSee(route('admin.customer.create'));
        $customerRes->assertDontSee('value="DELETE"', false);

        $this->actingAs($staff, 'staff')->get(route('admin.customer.create'))->assertForbidden();

        $aboutRes = $this->actingAs($staff, 'staff')->get(route('admin.about-us.index'));
        $aboutRes->assertOk();
        $aboutRes->assertSee('View Only');
        $aboutRes->assertDontSee('Update About Us');

        $this->actingAs($staff, 'staff')->put(route('admin.about-us.update'), [
            'description' => 'Should fail',
        ])->assertForbidden();
    }
}
