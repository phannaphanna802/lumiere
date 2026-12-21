<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function inactive(): static
    {
        return $this->afterCreating(fn (User $user) => $user->forceFill(['is_active' => false])->save());
    }

    /** Attach a staff role (super-admin | admin | staff). Roles must be seeded first. */
    public function withRole(string $slug): static
    {
        return $this->afterCreating(function (User $user) use ($slug) {
            $user->roles()->sync([Role::where('slug', $slug)->firstOrFail()->id]);
            $user->flushPermissionCache();
        });
    }
}
