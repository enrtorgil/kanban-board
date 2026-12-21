<?php

namespace Database\Factories;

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
            'password' => static::$password ??= Hash::make('password1'),
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if ($user->roles()->doesntExist()) {
                $user->assignRole(User::ROLE_USER);
            }
        });
    }

    public function superadmin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->syncRoles([User::ROLE_SUPERADMIN]));
    }

    public function guest(): static
    {
        return $this->state(fn () => ['email' => null, 'password' => null])
            ->afterMaking(fn (User $user) => $user->forceFill(['is_guest' => true]));
    }

    public function inactive(): static
    {
        return $this->afterMaking(fn (User $user) => $user->forceFill(['is_active' => false]));
    }
}
