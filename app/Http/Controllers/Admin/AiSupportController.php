<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\AiProviderConfiguration;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class AiSupportController extends Controller
{
    public function edit(SettingsService $settings, AiProviderConfiguration $ai): View
    {
        return view('admin.ai-support', [
            'enabled' => $settings->bool('ai_enabled'),
            'budget' => (float) $settings->get('ai_monthly_budget', 10),
            'provider' => $ai->provider(),
            'providers' => [
                'gemini' => [
                    'label' => 'Google Gemini',
                    'configured' => $ai->configured('gemini'),
                    'savedKey' => $ai->hasSavedKey('gemini'),
                    'model' => $ai->model('gemini'),
                ],
                'openai' => [
                    'label' => 'OpenAI',
                    'configured' => $ai->configured('openai'),
                    'savedKey' => $ai->hasSavedKey('openai'),
                    'model' => $ai->model('openai'),
                ],
            ],
        ]);
    }

    public function update(Request $request, SettingsService $settings, ActivityLogger $activity): RedirectResponse
    {
        $validated = $request->validate([
            'ai_enabled' => ['required', 'boolean'],
            'ai_monthly_budget' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'provider' => ['required', 'in:gemini,openai'],
            'gemini_api_key' => ['nullable', 'string', 'max:500'],
            'gemini_model' => ['nullable', 'string', 'max:100', 'regex:/\Agemini-[A-Za-z0-9._-]+\z/'],
            'remove_gemini_api_key' => ['nullable', 'boolean'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
            'openai_model' => ['nullable', 'string', 'max:100', 'regex:/\A[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
            'remove_openai_api_key' => ['nullable', 'boolean'],
        ]);

        $values = [
            'ai_enabled' => $request->boolean('ai_enabled'),
            'ai_monthly_budget' => number_format((float) $validated['ai_monthly_budget'], 2, '.', ''),
            'ai_provider' => $validated['provider'],
        ];

        foreach (['gemini', 'openai'] as $provider) {
            $model = $validated["{$provider}_model"] ?? null;
            if (filled($model)) {
                $values["ai_{$provider}_model"] = $model;
            }

            $apiKey = $validated["{$provider}_api_key"] ?? null;
            if (filled($apiKey)) {
                $values["ai_{$provider}_api_key"] = Crypt::encryptString($apiKey);
            } elseif ($request->boolean("remove_{$provider}_api_key")) {
                $values["ai_{$provider}_api_key"] = null;
            }
        }

        $settings->setMany($values, 'ai');
        $activity->log('ai_support.updated', 'AI support settings updated');

        return back()->with('success', 'AI support settings saved.');
    }
}
