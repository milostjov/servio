<?php

namespace Database\Factories;

use App\Models\PaymentRecipient;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Konsultacija',
            'Tehnicki pregled',
            'Dijagnostika',
            'Terenska intervencija',
        ]).' '.fake()->unique()->numberBetween(1, 999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'payment_recipient_id' => PaymentRecipient::factory(),
            'booking_prefix' => strtoupper(fake()->lexify('???')),
            'booking_expiry_hours' => fake()->randomElement([6, 12, 24, 48]),
            'description' => fake()->sentence(12),
            'price_amount' => fake()->randomElement([2500, 3000, 4500, 6000, 7500]),
            'currency' => 'RSD',
            'duration_minutes' => fake()->randomElement([30, 45, 60, 90]),
            'buffer_before_minutes' => fake()->randomElement([0, 5, 10]),
            'buffer_after_minutes' => fake()->randomElement([0, 10, 15]),
            'is_active' => true,
        ];
    }
}
