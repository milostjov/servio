<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class ServiceAdminAssignmentSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $serviceAdmin = User::query()
            ->where('role', UserRole::ServiceAdmin->value)
            ->first();

        if (! $serviceAdmin) {
            return;
        }

        $serviceIds = Service::query()
            ->orderBy('id')
            ->limit(2)
            ->pluck('id')
            ->values();

        if ($serviceIds->isEmpty()) {
            return;
        }

        $serviceAdmin->services()->syncWithoutDetaching(
            $serviceIds
                ->mapWithKeys(fn (int $serviceId, int $index) => [
                    $serviceId => ['is_primary' => $index === 0],
                ])
                ->all()
        );
    }
}
