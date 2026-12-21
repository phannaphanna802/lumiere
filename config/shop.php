<?php

/*
|--------------------------------------------------------------------------
| Shop configuration
|--------------------------------------------------------------------------
| Technical options only. Business data (store name, currency, delivery
| fees, payment methods ...) lives in the "settings" table and is edited
| from Admin > Settings.
*/

return [

    'require_verified_email' => (bool) env('SHOP_REQUIRE_VERIFIED_EMAIL', false),

    'demo_password' => env('DEMO_PASSWORD', 'password'),

    // Maximum quantity of one line in the cart.
    'max_quantity_per_item' => 20,

    'products_per_page' => 9,

    // Upload rules (kilobytes) shared by Form Requests.
    'uploads' => [
        'image_max_kb' => 4096,
        'image_mimes' => 'jpg,jpeg,png,webp',
        'proof_max_kb' => 4096,
        'proof_mimes' => 'jpg,jpeg,png,webp,pdf',
    ],

    // 3D models available in the Three.js viewer (resources/js/three/models.js).
    'model_types' => [
        'serum' => 'Dropper serum bottle',
        'jar' => 'Cream jar',
        'pump' => 'Pump bottle',
        'tube' => 'Squeeze tube',
    ],

    /*
    | Online payment gateways - prepared for future use.
    | Register a class implementing App\Contracts\PaymentGateway here.
    | An online payment is only marked "paid" after the gateway has
    | verified it server-side (see App\Services\PaymentService).
    */
    'gateways' => [
        // 'aba_payway' => App\Services\Gateways\AbaPaywayGateway::class,
    ],

    'security' => [
        'frame_options' => env('SECURITY_FRAME_OPTIONS', 'SAMEORIGIN'),
        'trusted_proxies' => env('TRUSTED_PROXIES'),
        'force_https' => (bool) env('FORCE_HTTPS', false),
    ],
];
