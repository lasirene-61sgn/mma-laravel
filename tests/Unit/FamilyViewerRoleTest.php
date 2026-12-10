<?php

namespace Tests\Unit;

use App\Models\Customer;
use Tests\TestCase;

class FamilyViewerRoleTest extends TestCase
{
    public function test_primary_member_permissions_and_effective_id(): void
    {
        $primary = new Customer([
            'id' => 10,
            'role' => 'primary',
            'parent_customer_id' => null,
        ]);
        $primary->id = 10;

        $this->assertFalse($primary->isFamilyViewer());
        $this->assertSame(10, $primary->effectiveCustomerId());

        $perms = $primary->getPermissionsArray();
        $this->assertSame('primary', $perms['role']);
        $this->assertFalse($perms['is_family_viewer']);
        $this->assertTrue($perms['can_register_events']);
        $this->assertTrue($perms['can_modify_events']);
        $this->assertTrue($perms['can_make_payments']);
        $this->assertTrue($perms['can_edit_profile']);
        $this->assertTrue($perms['can_manage_family']);
        $this->assertTrue($perms['can_view_events']);
    }

    public function test_family_viewer_permissions_and_effective_id(): void
    {
        $viewer = new Customer([
            'role' => 'family_viewer',
            'parent_customer_id' => 10,
        ]);
        $viewer->id = 99;

        $this->assertTrue($viewer->isFamilyViewer());
        $this->assertSame(10, $viewer->effectiveCustomerId());

        $perms = $viewer->getPermissionsArray();
        $this->assertSame('family_viewer', $perms['role']);
        $this->assertTrue($perms['is_family_viewer']);
        $this->assertFalse($perms['can_register_events']);
        $this->assertFalse($perms['can_modify_events']);
        $this->assertFalse($perms['can_make_payments']);
        $this->assertFalse($perms['can_edit_profile']);
        $this->assertFalse($perms['can_manage_family']);
        $this->assertFalse($perms['can_vote_polls']);
        $this->assertTrue($perms['can_view_events']);
        $this->assertTrue($perms['can_view_directory']);
        $this->assertTrue($perms['can_view_birthdays_anniversaries']);
    }
}
