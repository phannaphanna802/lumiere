<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

/**
 * Default store settings. These are starting values only: every one of them
 * can be changed in Admin > Settings / Content > Contact info, and existing
 * values are never overwritten when the seeder runs again.
 *
 * NOTE: the bank account and contact details below are DEMO values.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'store' => [
                'store_name' => 'Lumière Skincare',
                'store_tagline' => 'Considered skincare for luminous, healthy skin.',
                'store_logo' => null,
                'currency_code' => 'USD',
                'currency_symbol' => '$',
                'delivery_standard_fee' => '4.00',
                'delivery_standard_eta' => '2-4 business days',
                'delivery_express_fee' => '9.00',
                'delivery_express_eta' => 'Next business day',
                'free_shipping_threshold' => '80.00',
                'return_window_days' => '14',
                'payment_cod_enabled' => '1',
                'payment_bank_transfer_enabled' => '1',
                'bank_name' => 'DEMO Bank of Phnom Penh',
                'bank_account_name' => 'Lumiere Skincare Co., Ltd. (DEMO)',
                'bank_account_number' => '000 123 456 789',
                'bank_instructions' => 'Use your order number as the transfer reference, then upload the payment slip from your order page.',
                'mail_from_name' => 'Lumière Skincare',
                'mail_from_address' => 'hello@lumiere.test',
            ],
            'contact' => [
                'contact_email' => 'hello@lumiere.test',
                'contact_phone' => '+855 23 000 000',
                'contact_address' => 'No. 12, Street 240, Phnom Penh, Cambodia (DEMO address)',
                'contact_hours' => 'Monday – Saturday, 9:00 – 18:00',
                'social_instagram' => 'https://www.instagram.com/',
                'social_facebook' => 'https://www.facebook.com/',
            ],
        ];

        foreach ($defaults as $group => $values) {
            foreach ($values as $key => $value) {
                Setting::firstOrCreate(['key' => $key], ['group' => $group, 'value' => $value]);
            }
        }

        app(SettingsService::class)->flush();
    }
}
