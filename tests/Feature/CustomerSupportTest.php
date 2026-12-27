<?php

namespace Tests\Feature;

use App\Models\AiUsage;
use App\Models\Faq;
use App\Models\Setting;
use App\Services\AiProviderConfiguration;
use App\Services\SettingsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerSupportTest extends TestCase
{
    public function test_faq_answers_skip_the_gemini_api(): void
    {
        app(SettingsService::class)->setMany(['ai_enabled' => true]);
        Faq::create([
            'category' => 'Shipping',
            'question' => 'How long does shipping take?',
            'answer' => 'Standard shipping takes two to four business days.',
            'is_active' => true,
        ]);
        Http::fake();

        $this->postJson(route('support.chat'), ['message' => 'How long does shipping take?'])
            ->assertOk()
            ->assertJsonPath('source', 'faq')
            ->assertJsonPath('answer', 'Standard shipping takes two to four business days.');

        Http::assertNothingSent();
        $this->assertDatabaseHas('ai_usages', ['source' => 'faq', 'estimated_cost_usd' => 0]);
    }

    public function test_product_price_and_stock_answers_are_live_and_do_not_use_gemini(): void
    {
        app(SettingsService::class)->setMany(['ai_enabled' => true]);
        $product = $this->product(7, '40.00', '32.00', ['name' => 'Golden Elixir', 'status' => 'active']);
        Http::fake();

        $this->postJson(route('support.chat'), ['message' => 'What is the price and stock of Golden Elixir?'])
            ->assertOk()
            ->assertJsonPath('source', 'product')
            ->assertJsonPath('answer', 'Golden Elixir is $32.00 and 7 in stock.');

        Http::assertNothingSent();
        $this->assertDatabaseHas('ai_usages', ['source' => 'product', 'estimated_cost_usd' => 0]);
        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_gemini_answers_are_cached_and_usage_cost_is_tracked_once(): void
    {
        app(SettingsService::class)->setMany(['ai_enabled' => true, 'ai_monthly_budget' => '10.00']);
        config(['ai.providers.gemini.api_key' => 'test-key']);
        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Try a gentle cleanser first.']]]]],
                'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 20],
            ]),
        ]);

        foreach (range(1, 2) as $attempt) {
            $this->postJson(route('support.chat'), ['message' => 'Can you recommend a gentle skincare routine?'])
                ->assertOk()
                ->assertJsonPath('answer', 'Try a gentle cleanser first.')
                ->assertJsonPath('source', $attempt === 1 ? 'gemini' : 'cache');
        }

        Http::assertSentCount(1);
        $this->assertSame(2, AiUsage::count());
        $this->assertEqualsWithDelta(0.00008, (float) AiUsage::where('source', 'gemini')->sum('estimated_cost_usd'), 0.00000001);
        $this->assertDatabaseHas('ai_usages', ['source' => 'cache', 'estimated_cost_usd' => 0]);
    }

    public function test_spent_monthly_budget_blocks_new_gemini_requests(): void
    {
        app(SettingsService::class)->setMany(['ai_enabled' => true, 'ai_monthly_budget' => '0.01']);
        config(['ai.providers.gemini.api_key' => 'test-key']);
        AiUsage::create([
            'source' => 'gemini',
            'prompt_tokens' => 100,
            'completion_tokens' => 100,
            'estimated_cost_usd' => 0.01,
            'succeeded' => true,
            'created_at' => now(),
        ]);
        Http::fake();

        $this->postJson(route('support.chat'), ['message' => 'Can you recommend a gentle skincare routine?'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'AI support is currently unavailable. Please contact our team for help.');

        Http::assertNothingSent();
    }

    public function test_admin_dashboard_shows_ai_usage_only_when_enabled(): void
    {
        $settings = app(SettingsService::class);
        $settings->setMany(['ai_enabled' => true, 'ai_monthly_budget' => '10.00']);
        AiUsage::create([
            'source' => 'gemini',
            'prompt_tokens' => 100,
            'completion_tokens' => 20,
            'estimated_cost_usd' => 3.20,
            'succeeded' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($this->staff('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('AI usage overview')
            ->assertSee('$10.00')
            ->assertSee('$3.20')
            ->assertSee('$6.80')
            ->assertSee('32% used');

        $settings->set('ai_enabled', false);
        $this->actingAs($this->staff('admin'))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('AI usage overview');
    }

    public function test_storefront_chat_widget_is_only_rendered_when_enabled(): void
    {
        $settings = app(SettingsService::class);

        $this->get('/')->assertOk()->assertDontSee('Chat with us');

        $settings->set('ai_enabled', true);
        $this->get('/')->assertOk()->assertSee('Chat with us')->assertSee(route('support.chat'));
    }

    public function test_admin_can_enable_ai_and_set_the_monthly_budget(): void
    {
        $this->actingAs($this->staff('admin'))
            ->put(route('admin.ai-support.update'), [
                'ai_enabled' => '1',
                'ai_monthly_budget' => '25.50',
                'provider' => 'gemini',
                'gemini_model' => 'gemini-3.5-flash-lite',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', ['key' => 'ai_enabled', 'value' => '1']);
        $this->assertDatabaseHas('settings', ['key' => 'ai_monthly_budget', 'value' => '25.50']);
    }

    public function test_admin_can_save_an_encrypted_api_key_and_gemini_model(): void
    {
        $this->actingAs($this->staff('admin'))
            ->put(route('admin.ai-support.update'), [
                'ai_enabled' => '1',
                'ai_monthly_budget' => '10.00',
                'provider' => 'gemini',
                'gemini_api_key' => 'gemini-secret-test-key',
                'gemini_model' => 'gemini-3.5-flash-lite',
                'openai_model' => 'gpt-4o-mini',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $encryptedKey = Setting::query()->where('key', 'ai_gemini_api_key')->value('value');
        $this->assertNotSame('gemini-secret-test-key', $encryptedKey);
        $this->assertSame('gemini-secret-test-key', app(AiProviderConfiguration::class)->apiKey('gemini'));
        $this->assertDatabaseHas('settings', ['key' => 'ai_gemini_model', 'value' => 'gemini-3.5-flash-lite']);
        $this->assertSame('gemini-3.5-flash-lite', app(AiProviderConfiguration::class)->model('gemini'));

        $this->get(route('admin.ai-support.edit'))->assertOk()->assertDontSee('gemini-secret-test-key');

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'A helpful answer.']]]]],
                'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5],
            ]),
        ]);

        $this->postJson(route('support.chat'), ['message' => 'Can you recommend a skincare routine?'])
            ->assertOk()
            ->assertJsonPath('answer', 'A helpful answer.');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'models/gemini-3.5-flash-lite:generateContent')
            && $request->hasHeader('x-goog-api-key', 'gemini-secret-test-key'));
    }

    public function test_openai_can_be_selected_manually_and_usage_is_metered(): void
    {
        $this->actingAs($this->staff('admin'))
            ->put(route('admin.ai-support.update'), [
                'ai_enabled' => '1',
                'ai_monthly_budget' => '10.00',
                'provider' => 'openai',
                'gemini_model' => 'gemini-3.5-flash-lite',
                'openai_api_key' => 'openai-secret-test-key',
                'openai_model' => 'gpt-4o-mini',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'A gentle cleanser is a good start.']]],
                'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 20],
            ]),
        ]);

        $this->postJson(route('support.chat'), ['message' => 'Can you recommend a gentle skincare routine?'])
            ->assertOk()
            ->assertJsonPath('source', 'openai')
            ->assertJsonPath('answer', 'A gentle cleanser is a good start.');

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer openai-secret-test-key')
            && ($request->data()['model'] ?? null) === 'gpt-4o-mini');
        $this->assertDatabaseHas('ai_usages', ['source' => 'openai', 'provider' => 'openai']);
    }
}
