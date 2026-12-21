<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Newsletter;
use App\Models\Setting;
use App\Services\SettingsService;
use Tests\TestCase;

/** Smoke tests for the public pages plus the small public forms. */
class StorefrontTest extends TestCase
{
    public function test_the_public_pages_render_on_an_empty_store(): void
    {
        foreach (['/', '/shop', '/about', '/contact', '/faq', '/cart'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/this-page-does-not-exist')->assertNotFound();
    }

    public function test_product_pages_use_photos_and_homepage_keeps_3d_visualization(): void
    {
        $product = $this->product(10, '40.00', null, ['model_type' => 'serum']);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertDontSee('data-viewer-stage')
            ->assertDontSee('3D view');

        $this->get('/')
            ->assertOk()
            ->assertSee('data-hero-stage', false);
    }

    public function test_admin_dashboard_link_is_only_shown_to_active_staff_with_dashboard_access(): void
    {
        foreach (['super-admin', 'admin', 'staff'] as $role) {
            $this->actingAs($this->staff($role))
                ->get('/')
                ->assertOk()
                ->assertSee('href="'.route('admin.dashboard').'"', false)
                ->assertSee('class="inline-flex min-h-10 shrink-0', false)
                ->assertSee('Admin dashboard');
        }

        $this->actingAs($this->customer())
            ->get('/')
            ->assertOk()
            ->assertDontSee('Admin dashboard');

        $this->actingAs($this->staff('staff', ['is_active' => false]))
            ->get('/')
            ->assertRedirect()
            ->assertDontSee('Admin dashboard');
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy');
    }

    public function test_the_shop_can_be_searched_filtered_and_sorted(): void
    {
        $serums = $this->category(['name' => 'Serums', 'slug' => 'serums']);
        $masks = $this->category(['name' => 'Masks', 'slug' => 'masks']);
        $this->product(10, '90.00', null, ['name' => 'Golden Elixir', 'category_id' => $serums->id]);
        $this->product(10, '20.00', null, ['name' => 'Clay Ritual', 'category_id' => $masks->id]);
        $this->product(10, '50.00', null, ['name' => 'Hidden Draft', 'category_id' => $masks->id, 'status' => 'draft']);

        $this->get('/shop')->assertOk()->assertSee('Golden Elixir')->assertSee('Clay Ritual')->assertDontSee('Hidden Draft');
        $this->get('/shop?q=golden')->assertOk()->assertSee('Golden Elixir')->assertDontSee('Clay Ritual');
        $this->get('/shop?category=masks')->assertOk()->assertSee('Clay Ritual')->assertDontSee('Golden Elixir');
        $this->get('/shop?min_price=50&max_price=100')->assertOk()->assertSee('Golden Elixir')->assertDontSee('Clay Ritual');
        $this->get('/shop?sort=price_asc')->assertOk()->assertSeeInOrder(['Clay Ritual', 'Golden Elixir']);
        $this->get('/shop?sort=price_desc')->assertOk()->assertSeeInOrder(['Golden Elixir', 'Clay Ritual']);

        // Hostile input is validated instead of reaching the query.
        $this->get("/shop?sort=price;DROP TABLE products")->assertStatus(302);
        $this->get('/shop?q='.urlencode("' OR 1=1 --"))->assertOk()->assertDontSee('Golden Elixir');
    }

    public function test_quick_view_returns_a_fragment_for_active_products_only(): void
    {
        $product = $this->product(attributes: ['name' => 'Golden Elixir']);
        $draft = $this->product(attributes: ['status' => 'draft']);

        $this->get("/shop/quick-view/{$product->slug}")->assertOk()->assertSee('Golden Elixir');
        $this->get("/shop/quick-view/{$draft->slug}")->assertNotFound();
    }

    public function test_store_settings_drive_the_storefront(): void
    {
        Setting::where('key', 'store_name')->update(['value' => 'Maison Test']);
        app(SettingsService::class)->flush();

        $this->get('/')->assertOk()->assertSee('Maison Test');
    }

    public function test_a_visitor_can_subscribe_to_the_newsletter_once(): void
    {
        $this->post('/newsletter', ['email' => 'reader@example.com'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/newsletter', ['email' => 'reader@example.com'])->assertRedirect();
        $this->post('/newsletter', ['email' => 'nope'])->assertSessionHasErrorsIn('newsletter', 'email');

        $this->assertSame(1, Newsletter::count());

        $subscriber = Newsletter::firstOrFail();
        $this->get("/newsletter/unsubscribe/{$subscriber->token}")->assertRedirect();
        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
    }

    public function test_the_contact_form_stores_a_message_and_blocks_bots(): void
    {
        $payload = ['name' => 'Dara', 'email' => 'dara@example.com', 'subject' => 'Delivery question', 'message' => 'Do you deliver to Siem Reap province?'];

        $this->post('/contact', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, ContactMessage::count());

        // Honeypot field filled in => rejected.
        $this->post('/contact', $payload + ['website' => 'http://spam.example'])->assertSessionHasErrors('website');
        $this->post('/contact', ['name' => '', 'email' => 'x', 'subject' => '', 'message' => 'hi'])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->assertSame(1, ContactMessage::count());
    }
}
