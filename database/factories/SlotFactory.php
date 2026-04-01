<?php

namespace Database\Factories;

use App\Enums\SlotSource;
use App\Enums\SlotStatus;
use App\Models\Service;
use App\Models\Slot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Slot>
 */
class SlotFactory extends Factory
{
    protected $model = Slot::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('+1 day', '+30 days');
        $durationMinutes = fake()->randomElement([30, 45, 60, 90]);

        return [
            'service_id' => Service::factory(),
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify(sprintf('+%d minutes', $durationMinutes)),
            'capacity' => 1,
            'reserved_count' => 0,
            'status' => SlotStatus::Available,
            'source' => SlotSource::Generated,
            'notes' => null,
        ];
    }
}
