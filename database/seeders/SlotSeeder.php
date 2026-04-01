<?php

namespace Database\Seeders;

use App\Models\ScheduleRule;
use App\Models\Service;
use Illuminate\Database\Seeder;

class SlotSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $services = Service::query()->where('is_active', true)->get();

        if ($services->isEmpty()) {
            return;
        }

        foreach ($services as $service) {
            foreach ([1, 2, 3, 4, 5] as $dayOfWeek) {
                ScheduleRule::query()->updateOrCreate(
                    [
                        'service_id' => $service->id,
                        'day_of_week' => $dayOfWeek,
                        'start_time' => '09:00:00',
                        'end_time' => '17:00:00',
                    ],
                    [
                        'slot_interval_minutes' => $service->duration_minutes,
                        'capacity' => 4,
                        'valid_from' => null,
                        'valid_until' => null,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
