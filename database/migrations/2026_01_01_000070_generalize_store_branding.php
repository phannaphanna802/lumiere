<?php

use App\Services\SettingsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SETTING_DEFAULTS = [
        ['store_name', 'Lumière Skincare', 'Skincare Store'],
        ['store_tagline', 'Considered skincare for luminous, healthy skin.', 'Skincare for every routine and skin type.'],
        ['bank_account_name', 'Lumiere Skincare Co., Ltd. (DEMO)', 'Skincare Store (DEMO)'],
        ['mail_from_name', 'Lumière Skincare', 'Skincare Store'],
        ['mail_from_address', 'hello@lumiere.test', 'hello@skincare-store.test'],
        ['contact_email', 'hello@lumiere.test', 'hello@skincare-store.test'],
    ];

    private const OLD_STORY = "Lumière began with a simple belief: skin thrives on less. Each formula is built around a short list of proven actives, blended in small batches and tested on sensitive skin.\n\nNo fillers, no synthetic fragrance — only what your skin can truly use.";

    private const NEW_STORY = 'Explore skincare from the brands you love, with options for different routines, needs, and preferences. Compare ingredients, learn how to use each product, and choose what works for you.';

    public function up(): void
    {
        foreach (self::SETTING_DEFAULTS as [$key, $old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }

        DB::table('banners')
            ->where('placement', 'story')
            ->where('eyebrow', 'Our philosophy')
            ->where('title', 'Fewer ingredients. *More intention.*')
            ->where('subtitle', self::OLD_STORY)
            ->update([
                'eyebrow' => 'Skincare for every routine',
                'title' => 'Find what feels right for your skin.',
                'subtitle' => self::NEW_STORY,
                'cta_label' => 'Explore skincare',
                'cta_url' => '/shop',
            ]);

        Cache::forget(SettingsService::CACHE_KEY);
    }

    public function down(): void
    {
        foreach (self::SETTING_DEFAULTS as [$key, $old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $old]);
        }

        DB::table('banners')
            ->where('placement', 'story')
            ->where('eyebrow', 'Skincare for every routine')
            ->where('title', 'Find what feels right for your skin.')
            ->where('subtitle', self::NEW_STORY)
            ->update([
                'eyebrow' => 'Our philosophy',
                'title' => 'Fewer ingredients. *More intention.*',
                'subtitle' => self::OLD_STORY,
                'cta_label' => 'Read our story',
                'cta_url' => '/about',
            ]);

        Cache::forget(SettingsService::CACHE_KEY);
    }
};
