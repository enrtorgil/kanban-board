<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\User;
use App\Support\Colors;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'color' => Colors::random(),
        ];
    }
}
