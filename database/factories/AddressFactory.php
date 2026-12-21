<?php

namespace Database\Factories;

use App\Models\Address;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'phone' => '+855 12 345 678',
            'line1' => fake()->streetAddress(),
            'city' => fake()->city(),
            'country' => 'Cambodia',
            'is_default' => true,
        ];
    }
}
