@extends('layouts.admin')

@section('title', 'AI support')
@section('subtitle', 'Customer chat, AI provider configuration, and monthly usage controls.')

@section('content')
    <div class="grid gap-5 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">AI customer support</h2></div>
            <form method="POST" action="{{ route('admin.ai-support.update') }}" class="a-card-body space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="ai_enabled" value="0">
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="ai_enabled" value="1" @checked($enabled) class="mt-1 size-4 rounded border-line text-accent focus:ring-accent">
                    <span>
                        <span class="block font-medium">Enable customer chat</span>
                        <span class="mt-1 block text-sm text-ink-soft">Answers common FAQs and live product questions without an AI call. Other questions use the selected provider.</span>
                    </span>
                </label>

                <div>
                    <label for="ai_monthly_budget" class="a-label">Monthly budget (USD)</label>
                    <input id="ai_monthly_budget" name="ai_monthly_budget" type="number" min="0.01" max="100000" step="0.01" required value="{{ old('ai_monthly_budget', number_format($budget, 2, '.', '')) }}" class="a-input mt-1 max-w-xs">
                    @error('ai_monthly_budget')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                </div>

                <div class="border-t border-line pt-5">
                    <h3 class="font-medium">Active AI provider</h3>
                    <label for="provider" class="a-label mt-3">Provider used for new AI answers</label>
                    <select id="provider" name="provider" required class="a-input mt-1 max-w-xs">
                        <option value="gemini" @selected($provider === 'gemini')>Google Gemini</option>
                        <option value="openai" @selected($provider === 'openai')>OpenAI</option>
                    </select>
                    @error('provider')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-ink-faint">Choose one provider. There is no automatic fallback between providers.</p>
                </div>

                @foreach ($providers as $providerId => $providerConfig)
                    <div class="border-t border-line pt-5">
                        <h3 class="font-medium">{{ $providerConfig['label'] }}</h3>
                        <p class="mt-1 text-sm text-ink-soft">API keys are encrypted in MySQL and never shown again. Leave a key blank to keep it unchanged.</p>

                        <label for="{{ $providerId }}_api_key" class="a-label mt-4">{{ $providerConfig['label'] }} API key</label>
                        <input id="{{ $providerId }}_api_key" name="{{ $providerId }}_api_key" type="password" autocomplete="new-password" maxlength="500" placeholder="{{ $providerConfig['savedKey'] ? 'Key saved — enter a new key to replace it' : 'Paste your '.$providerConfig['label'].' API key' }}" class="a-input mt-1 max-w-xl">
                        @error($providerId.'_api_key')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror

                        @if ($providerConfig['savedKey'])
                            <label class="mt-3 flex items-center gap-2 text-sm text-ink-soft">
                                <input type="checkbox" name="remove_{{ $providerId }}_api_key" value="1" class="size-4 rounded border-line text-accent focus:ring-accent">
                                Remove saved key (fall back to the environment key, if set)
                            </label>
                        @endif

                        <label for="{{ $providerId }}_model" class="a-label mt-4">{{ $providerConfig['label'] }} model ID</label>
                        <input id="{{ $providerId }}_model" name="{{ $providerId }}_model" type="text" maxlength="100" value="{{ old($providerId.'_model', $providerConfig['model']) }}" class="a-input mt-1 max-w-xs">
                        @error($providerId.'_model')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
                    </div>
                @endforeach

                <div class="rounded-lg bg-stone-50 p-3 text-xs leading-relaxed text-ink-soft">
                    Keys saved here take precedence over <code>GEMINI_API_KEY</code> and <code>OPENAI_API_KEY</code> in the server environment. Token prices are estimates; configure <code>GEMINI_*_COST_PER_MILLION</code> and <code>OPENAI_*_COST_PER_MILLION</code> to match the selected models.
                </div>

                <button type="submit" class="a-btn a-btn-primary">Save AI settings</button>
            </form>
        </section>

        <section class="a-card">
            <div class="a-card-head"><h2 class="a-card-title">Active provider connection</h2></div>
            <div class="a-card-body space-y-4 text-sm">
                <p class="flex items-center justify-between gap-4">
                    <span>{{ $providers[$provider]['label'] }}</span>
                    <span class="font-medium {{ $providers[$provider]['configured'] ? 'text-emerald-700' : 'text-amber-700' }}">{{ $providers[$provider]['configured'] ? 'Configured' : 'Not configured' }}</span>
                </p>
                <p class="flex items-center justify-between gap-4"><span>Model</span><span class="font-medium">{{ $providers[$provider]['model'] }}</span></p>
            </div>
        </section>
    </div>
@endsection
