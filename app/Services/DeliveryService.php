<?php

namespace App\Services;

use App\Support\Money;

/**
 * Delivery methods and fees. Fees come from Admin > Settings.
 */
class DeliveryService
{
    public function __construct(protected SettingsService $settings)
    {
    }

    /** @return array<string, array{label: string, eta: string, fee_cents: int}> */
    public function methods(): array
    {
        return [
            'standard' => [
                'label' => 'Standard Delivery',
                'eta' => (string) $this->settings->get('delivery_standard_eta', '2-4 business days'),
                'fee_cents' => Money::toCents($this->settings->get('delivery_standard_fee', '0')),
            ],
            'express' => [
                'label' => 'Express Delivery',
                'eta' => (string) $this->settings->get('delivery_express_eta', 'Next business day'),
                'fee_cents' => Money::toCents($this->settings->get('delivery_express_fee', '0')),
            ],
        ];
    }

    public function exists(string $method): bool
    {
        return array_key_exists($method, $this->methods());
    }

    public function freeShippingThresholdCents(): int
    {
        return Money::toCents($this->settings->get('free_shipping_threshold', '0'));
    }

    /**
     * Fee for a method. Standard delivery becomes free once the discounted
     * subtotal reaches the free-shipping threshold.
     */
    public function feeCents(string $method, int $discountedSubtotalCents): int
    {
        $methods = $this->methods();
        $method = $this->exists($method) ? $method : 'standard';
        $threshold = $this->freeShippingThresholdCents();

        if ($discountedSubtotalCents <= 0) {
            return 0;
        }

        if ($method === 'standard' && $threshold > 0 && $discountedSubtotalCents >= $threshold) {
            return 0;
        }

        return $methods[$method]['fee_cents'];
    }
}
