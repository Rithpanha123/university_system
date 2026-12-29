<?php

namespace Tests\Unit;

use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

class UserModulePermissionTest extends TestCase
{
    public function test_module_visibility_uses_role_permissions_and_aliases(): void
    {
        $staff = new User();
        $staff->setRelation('role', new Role(['role_name' => 'បុគ្គលិក']));

        $this->assertTrue($staff->canViewModule('dashboard'));
        $this->assertTrue($staff->canViewModule('students'));
        $this->assertFalse($staff->canViewModule('users'));

        $admin = new User();
        $admin->setRelation('role', new Role(['role_name' => 'Administrator']));
        $this->assertTrue($admin->canViewModule('users'));

        $unknownRole = new User();
        $unknownRole->setRelation('role', new Role(['role_name' => 'Custom role']));
        $this->assertTrue($unknownRole->canViewModule('dashboard'));
        $this->assertFalse($unknownRole->canViewModule('students'));
    }

    public function test_sidebar_hides_modules_not_assigned_to_the_users_role(): void
    {
        $staff = new User();
        $staff->setRelation('role', new Role(['role_name' => 'Staff']));
        $this->actingAs($staff);

        $sidebar = view('partials.sidebar')->render();

        $this->assertStringContainsString('Dashboard', $sidebar);
        $this->assertStringContainsString('ថ្នាក់រៀន', $sidebar);
        $this->assertStringNotContainsString('អ្នកប្រើប្រាស់', $sidebar);
        $this->assertStringNotContainsString('វិក្កយបត្រ', $sidebar);
        $this->assertStringNotContainsString('settings-dropdown', $sidebar);
    }

    public function test_sidebar_has_a_single_setting_dropdown_and_dark_mode_toggle(): void
    {
        $admin = new User();
        $admin->setRelation('role', new Role(['role_name' => 'Admin']));
        $this->actingAs($admin);

        $sidebar = view('partials.sidebar')->render();

        // One "Setting" dropdown holds every admin setting page (one click opens it).
        $this->assertStringContainsString('data-target="settings-dropdown"', $sidebar);
        $this->assertStringContainsString('id="settings-dropdown"', $sidebar);
        $this->assertStringContainsString('>Setting<', $sidebar);
        $this->assertStringContainsString(route('admin.permissions.index'), $sidebar);
        $this->assertStringContainsString(route('admin.terms.index'), $sidebar);
        $this->assertStringContainsString(route('admin.access.index'), $sidebar);
        $this->assertStringContainsString(route('admin.invoice-designer.index'), $sidebar);

        // The setting pages are menu items inside the dropdown, not top-level rows.
        $this->assertStringNotContainsString('data-target="permissions', $sidebar);

        // Dark mode switch lives in the sidebar footer.
        $this->assertStringContainsString('id="themeToggle"', $sidebar);
        $this->assertStringContainsString('Dark mode', $sidebar);

        // The navbar has a quick switch too (same shared state).
        $navbar = view('partials.navbar')->render();
        $this->assertStringContainsString('id="themeToggleTop"', $navbar);
    }

    public function test_classroom_group_uses_plain_single_click_rows(): void
    {
        $admin = new User();
        $admin->setRelation('role', new Role(['role_name' => 'Admin']));
        $this->actingAs($admin);

        $sidebar = view('partials.sidebar')->render();

        // Each classroom item is one plain row (direct link to its list page).
        $this->assertStringContainsString('nav-sub', $sidebar);
        $this->assertStringContainsString(route('classes.index'), $sidebar);
        $this->assertStringContainsString(route('student-courses.index'), $sidebar);

        // No "＋" create shortcut on the rows anymore.
        $this->assertStringNotContainsString('nav-plus', $sidebar);
        $this->assertStringNotContainsString(route('classes.create'), $sidebar);

        // Long label shortened so it fits on the sidebar without heavy wrapping.
        $this->assertStringContainsString('និស្សិតតាមមុខវិជ្ជា', $sidebar);
        $this->assertStringNotContainsString('ដាក់និស្សិតតាមមុខវិជ្ជា', $sidebar);

        // Old nested dropdown markup inside the classroom package is gone.
        $this->assertStringNotContainsString('Class-dropdown', $sidebar);
        $this->assertStringNotContainsString('student-courses-dropdown', $sidebar);
    }
}
