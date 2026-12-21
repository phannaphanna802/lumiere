<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Ingredient;
use App\Models\Page;
use App\Services\OrderService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Write actions of the remaining admin modules: content, settings, reports, dashboard. */
class AdminBackOfficeTest extends TestCase
{
    public function test_the_dashboard_shows_real_figures(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($this->customer(), $this->product(10, '50.00', null, ['name' => 'Golden Elixir']), 2);
        app(OrderService::class)->transition($order, OrderStatus::Confirmed, $admin);
        $this->product(1, attributes: ['name' => 'Nearly Gone Mask', 'low_stock_threshold' => 5]);

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee(money('100.00'))
            ->assertSee($order->order_number)
            ->assertSee('Golden Elixir')
            ->assertSee('Nearly Gone Mask');
    }

    public function test_store_settings_can_be_updated_and_change_the_checkout(): void
    {
        Storage::fake('public');
        $admin = $this->staff('admin');

        $this->actingAs($admin)->put('/admin/settings', [
            'store_name' => 'Maison Lumière', 'store_tagline' => 'Quiet luxury', 'currency_code' => 'EUR', 'currency_symbol' => '€',
            'delivery_standard_fee' => '6.50', 'delivery_standard_eta' => '3 days', 'delivery_express_fee' => '12', 'delivery_express_eta' => '1 day',
            'free_shipping_threshold' => '200', 'return_window_days' => 30,
            'payment_cod_enabled' => '1', 'payment_bank_transfer_enabled' => '0',
            'mail_from_name' => 'Maison', 'mail_from_address' => 'hello@example.com',
            'logo' => UploadedFile::fake()->image('logo.png', 300, 100),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Maison Lumière', setting('store_name'));
        $this->assertSame('€10.00', money('10'));
        Storage::disk('public')->assertExists(setting('store_logo'));

        // The new fee and the disabled payment method are used by the next checkout.
        $customer = $this->customer();
        $this->cartFor($customer, $this->product(10, '20.00'), 1);
        $this->actingAs($customer)->post('/checkout', $this->checkoutData(['payment_method' => 'bank_transfer']))->assertSessionHasErrors('payment_method');
        $this->actingAs($customer)->post('/checkout', $this->checkoutData())->assertSessionHasNoErrors();

        $order = $customer->orders()->firstOrFail();
        $this->assertSame('6.50', $order->shipping_fee);
        $this->assertSame('EUR', $order->currency);
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs($this->staff('admin'))->put('/admin/settings', [
            'store_name' => '', 'currency_code' => 'DOLLARS', 'delivery_standard_fee' => '-1', 'payment_bank_transfer_enabled' => '1',
            'logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml'),
        ])->assertSessionHasErrors(['store_name', 'currency_code', 'delivery_standard_fee', 'bank_name', 'bank_account_number', 'logo', 'mail_from_address']);
    }

    public function test_a_staff_member_can_change_their_own_password(): void
    {
        $staff = $this->staff('staff');

        $this->actingAs($staff)->put('/admin/my-password', [
            'current_password' => 'wrong-password', 'password' => 'new-secret-42', 'password_confirmation' => 'new-secret-42',
        ])->assertSessionHasErrors();

        $this->actingAs($staff)->put('/admin/my-password', [
            'current_password' => 'password', 'password' => 'new-secret-42', 'password_confirmation' => 'new-secret-42',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret-42', $staff->fresh()->password));
    }

    public function test_banners_can_be_managed_and_appear_on_the_homepage(): void
    {
        Storage::fake('public');
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/banners', [
            'placement' => 'promo', 'eyebrow' => 'Limited', 'title' => 'The Winter Ritual Set', 'subtitle' => 'Save on the full routine.',
            'cta_label' => 'Shop the set', 'cta_url' => '/shop', 'is_active' => '1', 'image' => UploadedFile::fake()->image('promo.jpg', 1200, 800),
        ])->assertRedirect('/admin/banners')->assertSessionHasNoErrors();

        $banner = Banner::firstOrFail();
        Storage::disk('public')->assertExists($banner->image);
        $this->get('/')->assertOk()->assertSee('The Winter Ritual Set');

        // Only same-site paths or http(s) links are accepted (no javascript: URLs).
        $this->actingAs($admin)->put("/admin/banners/{$banner->id}", ['placement' => 'promo', 'title' => 'X', 'cta_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('cta_url');

        $this->actingAs($admin)->put("/admin/banners/{$banner->id}", ['placement' => 'promo', 'title' => 'The Winter Ritual Set', 'is_active' => '0'])
            ->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertOk()->assertDontSee('The Winter Ritual Set');

        $this->actingAs($admin)->delete("/admin/banners/{$banner->id}")->assertRedirect();
        $this->assertModelMissing($banner);
        Storage::disk('public')->assertMissing($banner->image);
    }

    public function test_faqs_can_be_managed(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/faqs', ['category' => 'Orders', 'question' => 'Can I change my order?', 'answer' => 'Yes, while it is pending.', 'is_active' => '1'])
            ->assertRedirect('/admin/faqs')->assertSessionHasNoErrors();
        $faq = Faq::firstOrFail();
        $this->get('/faq')->assertOk()->assertSee('Can I change my order?');

        $this->actingAs($admin)->put("/admin/faqs/{$faq->id}", ['category' => 'Orders', 'question' => 'Can I edit my order?', 'answer' => 'Yes.', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('Can I edit my order?', $faq->fresh()->question);

        $this->actingAs($admin)->delete("/admin/faqs/{$faq->id}")->assertRedirect();
        $this->assertModelMissing($faq);
    }

    public function test_policy_pages_and_contact_information_can_be_edited(): void
    {
        $this->seed(\Database\Seeders\PageSeeder::class);
        $admin = $this->staff('admin');
        $page = Page::where('slug', 'return-policy')->firstOrFail();

        $this->actingAs($admin)->put("/admin/pages/{$page->id}", ['title' => 'Returns', 'body' => "## Thirty days\n\nSend it back within **30 days**. <script>alert(1)</script>"])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->get('/return-policy')->assertOk()
            ->assertSee('<strong>30 days</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($admin)->put('/admin/contact-information', ['contact_email' => 'care@example.com', 'contact_phone' => '+855 23 000 111', 'social_instagram' => 'not a url'])
            ->assertSessionHasErrors('social_instagram');
        $this->actingAs($admin)->put('/admin/contact-information', ['contact_email' => 'care@example.com', 'contact_phone' => '+855 23 000 111'])
            ->assertSessionHasNoErrors();

        auth()->logout();
        $this->get('/contact')->assertOk()->assertSee('care@example.com')->assertSee('+855 23 000 111');
    }

    public function test_ingredients_and_skin_types_can_be_managed(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/attributes/ingredients', ['name' => 'Bakuchiol', 'benefit' => 'Smooths', 'is_featured' => '1'])->assertSessionHasNoErrors();
        $ingredient = Ingredient::where('slug', 'bakuchiol')->firstOrFail();

        $this->actingAs($admin)->put("/admin/attributes/ingredients/{$ingredient->id}", ['name' => 'Bakuchiol 1%'])->assertSessionHasNoErrors();
        $this->assertSame('Bakuchiol 1%', $ingredient->fresh()->name);

        $this->actingAs($admin)->post('/admin/attributes/skin-types', ['name' => 'Combination'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('skin_types', ['name' => 'Combination']);

        $this->actingAs($admin)->delete("/admin/attributes/ingredients/{$ingredient->id}")->assertRedirect();
        $this->assertModelMissing($ingredient);

        $this->actingAs($admin)->get('/admin/attributes/nonsense')->assertNotFound();
    }

    public function test_contact_messages_can_be_read_and_deleted(): void
    {
        $admin = $this->staff('admin');
        $this->post('/contact', ['name' => 'Dara', 'email' => 'dara@example.com', 'subject' => 'Delivery question', 'message' => 'Do you deliver to Siem Reap province?']);
        $message = ContactMessage::firstOrFail();

        $this->actingAs($admin)->get("/admin/messages/{$message->id}")->assertOk()->assertSee('Do you deliver to Siem Reap province?');
        $this->assertNotSame('new', $message->fresh()->status);

        $this->actingAs($admin)->delete("/admin/messages/{$message->id}")->assertRedirect();
        $this->assertModelMissing($message);
    }

    public function test_reports_render_for_every_period_and_export_csv(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($this->customer(['name' => 'Sokha Chan']), $this->product(10, '50.00', null, ['name' => 'Golden Elixir']), 2);
        app(OrderService::class)->transition($order, OrderStatus::Confirmed, $admin);

        foreach (['daily', 'weekly', 'monthly', 'yearly'] as $period) {
            $this->actingAs($admin)->get("/admin/reports?period={$period}")->assertOk()->assertSee('Golden Elixir');
        }
        $this->actingAs($admin)->get('/admin/reports?period=hourly')->assertStatus(302);

        foreach (['sales' => '100.00', 'products' => 'Golden Elixir', 'customers' => 'Sokha Chan'] as $report => $expected) {
            $response = $this->actingAs($admin)->get("/admin/reports/export/{$report}?period=monthly");
            $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
            $this->assertStringContainsString($expected, $response->streamedContent());
        }

        $this->actingAs($admin)->get('/admin/reports/export/secrets')->assertNotFound();
    }

    public function test_csv_exports_neutralise_spreadsheet_formulas(): void
    {
        $admin = $this->staff('admin');
        $order = $this->placeOrder($this->customer(['name' => '=HYPERLINK("http://evil.test")']), $this->product(10), 1);
        app(OrderService::class)->transition($order, OrderStatus::Confirmed, $admin);

        $csv = $this->actingAs($admin)->get('/admin/reports/export/customers?period=monthly')->streamedContent();

        $this->assertStringNotContainsString("\n=HYPERLINK", $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv);
    }

    public function test_notifications_can_be_opened_and_marked_as_read(): void
    {
        $staff = $this->staff('staff');
        $order = $this->placeOrder($this->customer(), $this->product(10));

        $notification = $staff->unreadNotifications()->firstOrFail();
        $this->actingAs($staff)->get('/admin/notifications')->assertOk()->assertSee($order->order_number);

        $this->actingAs($staff)->get("/admin/notifications/{$notification->id}/open")->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);

        $this->placeOrder($this->customer(), $this->product(10));
        $this->actingAs($staff)->post('/admin/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $staff->unreadNotifications()->count());
    }

    public function test_admin_actions_are_written_to_the_activity_log(): void
    {
        $super = $this->staff('super-admin');
        $product = $this->product(10, attributes: ['name' => 'Logged Serum']);

        $this->actingAs($super)->post('/admin/inventory/adjust', ['product_id' => $product->id, 'mode' => 'add', 'quantity' => 5, 'note' => 'Restock'])->assertSessionHas('success');

        $this->assertDatabaseHas('activity_logs', ['action' => 'inventory.adjusted', 'user_id' => $super->id]);
        $this->actingAs($super)->get('/admin/activity')->assertOk()->assertSee('Logged Serum');
    }
}
