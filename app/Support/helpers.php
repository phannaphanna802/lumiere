<?php

use App\Services\SettingsService;
use App\Support\Money;

if (! function_exists('setting')) {
    /**
     * Read a store setting (cached). Example: setting('store_name').
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->get($key, $default);
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount with the store currency symbol. Example: money(12.5) => "$12.50".
     */
    function money(string|int|float|null $amount): string
    {
        return Money::format($amount);
    }
}

if (! function_exists('media_url')) {
    /**
     * Public URL of a file stored on the "public" disk, with an optional fallback.
     */
    function media_url(?string $path, ?string $fallback = null): string
    {
        if (blank($path)) {
            return $fallback ?? asset('images/placeholder.svg');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset('storage/'.ltrim($path, '/'));
    }
}

if (! function_exists('emphasis')) {
    /**
     * Escape a headline and turn *starred words* into italics.
     * Lets admins style CMS headlines without being allowed to enter HTML.
     */
    function emphasis(?string $text): \Illuminate\Support\HtmlString
    {
        $escaped = e((string) $text);

        return new \Illuminate\Support\HtmlString(
            nl2br(preg_replace('/\*([^*]+)\*/', '<em class="font-normal italic">$1</em>', $escaped))
        );
    }
}
