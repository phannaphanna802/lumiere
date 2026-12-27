<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;

class AiProviderConfiguration
{
    private const PROVIDERS = ['gemini', 'openai'];

    public function __construct(private readonly SettingsService $settings) {}

    public function provider(): string
    {
        $provider = (string) $this->settings->get('ai_provider', 'gemini');
        $this->assertProvider($provider);

        return $provider;
    }

    public function apiKey(?string $provider = null): ?string
    {
        $provider ??= $this->provider();
        $this->assertProvider($provider);
        $encryptedKey = $this->settings->get("ai_{$provider}_api_key");

        if (filled($encryptedKey)) {
            return Crypt::decryptString($encryptedKey);
        }

        $environmentKey = config("ai.providers.{$provider}.api_key");

        return filled($environmentKey) ? (string) $environmentKey : null;
    }

    public function model(?string $provider = null): string
    {
        $provider ??= $this->provider();
        $this->assertProvider($provider);

        return (string) $this->settings->get(
            "ai_{$provider}_model",
            config("ai.providers.{$provider}.model")
        );
    }

    public function configured(?string $provider = null): bool
    {
        return filled($this->apiKey($provider));
    }

    public function hasSavedKey(string $provider): bool
    {
        $this->assertProvider($provider);

        return filled($this->settings->get("ai_{$provider}_api_key"));
    }

    private function assertProvider(string $provider): void
    {
        if (! in_array($provider, self::PROVIDERS, true)) {
            throw new InvalidArgumentException("Unsupported AI provider [{$provider}].");
        }
    }
}
