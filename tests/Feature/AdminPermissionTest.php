<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPermissionTest extends TestCase
{
    /** Every admin index page with the roles that may open it. */
    public static function modules(): array
    {
        $all = ['super-admin', 'admin', 'staff'];
        $managers = ['super-admin', 'admin'];

        return [
            'dashboard' => ['/admin', $all],
            'orders' => ['/admin/orders', $all],
            'inventory' => ['/admin/inventory', $all],
            'inventory history' => ['/admin/inventory/history', $all],
            'reviews' => ['/admin/reviews', $all],
            'notifications' => ['/admin/notifications', $all],
            'my account' => ['/admin/my-account', $all],
            'search' => ['/admin/search?q=test', $all],
            'products' => ['/admin/products', $managers],
            'product form' => ['/admin/products/create', $managers],
            'categories' => ['/admin/categories', $managers],
            'attributes' => ['/admin/attributes/ingredients', $managers],
            'customers' => ['/admin/customers', $managers],
            'coupons' => ['/admin/coupons', $managers],
            'banners' => ['/admin/banners', $managers],
            'faqs' => ['/admin/faqs', $managers],
            'pages' => ['/admin/pages', $managers],
            'contact info' => ['/admin/contact-information', $managers],
            'messages' => ['/admin/messages', $managers],
            'subscribers' => ['/admin/subscribers', $managers],
            'reports' => ['/admin/reports', $managers],
            'settings' => ['/admin/settings', $managers],
            'users' => ['/admin/users', ['super-admin']],
            'roles' => ['/admin/roles', ['super-admin']],
            'activity log' => ['/admin/activity', ['super-admin']],
        ];
    }

    #[DataProvider('modules')]
    public function test_each_module_is_only_open_to_authorised_roles(string $url, array $allowedRoles): void
    {
        foreach (['super-admin', 'admin', 'staff'] as $role) {
            $response = $this->actingAs($this->staff($role))->get($url);

            in_array($role, $allowedRoles, true)
                ? $response->assertOk()
                : $response->assertForbidden();
        }
    }

    public function test_staff_cannot_change_data_outside_their_modules(): void
    {
        $staff = $this->staff('staff');
        $product = $this->product();

        $this->actingAs($staff)->delete("/admin/products/{$product->id}")->assertForbidden();
        $this->actingAs($staff)->post('/admin/coupons', ['code' => 'FREE', 'type' => 'percent', 'value' => 100, 'usage_limit_per_user' => 1])->assertForbidden();
        $this->actingAs($staff)->put('/admin/settings', ['store_name' => 'Hacked'])->assertForbidden();

        $this->assertNotSoftDeleted($product);
        $this->assertDatabaseMissing('coupons', ['code' => 'FREE']);
    }

    public function test_a_deactivated_staff_member_loses_access(): void
    {
        $staff = $this->staff('admin', ['is_active' => false]);

        $this->actingAs($staff)->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_a_super_admin_can_create_admin_users(): void
    {
        $super = $this->staff('super-admin');

        $this->actingAs($super)->post('/admin/users', [
            'name' => 'New Staff', 'email' => 'new.staff@example.com',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234',
            'role_id' => Role::where('slug', 'staff')->value('id'), 'is_active' => '1',
        ])->assertRedirect('/admin/users')->assertSessionHasNoErrors();

        $user = User::where('email', 'new.staff@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('staff'));
        $this->assertTrue($user->can('orders.manage'));
        $this->assertFalse($user->can('products.manage'));
    }

    public function test_an_admin_cannot_reach_user_management_at_all(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'password' => 'secret1234', 'password_confirmation' => 'secret1234',
            'role_id' => Role::where('slug', 'super-admin')->value('id'),
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_only_a_super_admin_can_grant_the_super_admin_role(): void
    {
        // Give the Admin role "users.manage" to prove the policy still blocks the promotion.
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $adminRole->permissions()->syncWithoutDetaching(\App\Models\Permission::where('slug', 'users.manage')->pluck('id'));
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'password' => 'secret1234', 'password_confirmation' => 'secret1234',
            'role_id' => Role::where('slug', 'super-admin')->value('id'), 'is_active' => '1',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_the_last_super_admin_cannot_be_demoted_or_deleted(): void
    {
        $super = $this->staff('super-admin');

        $this->actingAs($super)->put("/admin/users/{$super->id}", [
            'name' => $super->name, 'email' => $super->email, 'role_id' => Role::where('slug', 'staff')->value('id'), 'is_active' => '1',
        ])->assertSessionHas('error');

        $this->actingAs($super)->delete("/admin/users/{$super->id}")->assertForbidden();

        $this->assertTrue($super->fresh()->isSuperAdmin());
    }

    public function test_role_permissions_can_be_edited_but_not_for_the_super_admin(): void
    {
        $super = $this->staff('super-admin');
        $staffRole = Role::where('slug', 'staff')->firstOrFail();
        $superRole = Role::where('slug', 'super-admin')->firstOrFail();
        $permission = \App\Models\Permission::where('slug', 'coupons.manage')->firstOrFail();

        $this->actingAs($super)->put("/admin/roles/{$staffRole->id}", ['permissions' => [$permission->id]])->assertSessionHasNoErrors();
        $this->assertSame(['coupons.manage'], $staffRole->permissions()->pluck('slug')->all());

        $this->actingAs($super)->put("/admin/roles/{$superRole->id}", ['permissions' => []])->assertForbidden();
    }

    public function test_an_admin_can_deactivate_a_customer(): void
    {
        $admin = $this->staff('admin');
        $customer = $this->customer();

        $this->actingAs($admin)->get("/admin/customers/{$customer->id}")->assertOk();
        $this->actingAs($admin)->patch("/admin/customers/{$customer->id}/status")->assertRedirect();

        $this->assertFalse($customer->fresh()->is_active);
    }
}
