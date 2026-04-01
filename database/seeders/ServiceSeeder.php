<?php

namespace Database\Seeders;

use App\Models\PaymentRecipient;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $defaultRecipient = PaymentRecipient::query()->where('is_default', true)->first();

        $services = [
            [
                'name' => 'Osnovna konsultacija',
                'description' => 'Uvodni termin za procenu zahteva korisnika i definisanje narednih koraka.',
                'booking_prefix' => 'KON',
                'booking_expiry_hours' => 24,
                'price_amount' => 2500,
                'duration_minutes' => 30,
            ],
            [
                'name' => 'Napredna konsultacija',
                'description' => 'Detaljnija analiza problema i preporuke za dalju realizaciju usluge.',
                'booking_prefix' => 'NPK',
                'booking_expiry_hours' => 24,
                'price_amount' => 4500,
                'duration_minutes' => 60,
            ],
            [
                'name' => 'Terenska intervencija',
                'description' => 'Dolazak na lokaciju korisnika i izvrsenje dogovorene usluge na terenu.',
                'booking_prefix' => 'TER',
                'booking_expiry_hours' => 24,
                'price_amount' => 7500,
                'duration_minutes' => 90,
            ],
        ];

        foreach ($services as $service) {
            Service::query()->updateOrCreate(
                ['slug' => Str::slug($service['name'])],
                [
                    'name' => $service['name'],
                    'slug' => Str::slug($service['name']),
                    'payment_recipient_id' => $defaultRecipient?->id,
                    'booking_prefix' => $service['booking_prefix'],
                    'booking_expiry_hours' => $service['booking_expiry_hours'],
                    'description' => $service['description'],
                    'price_amount' => $service['price_amount'],
                    'currency' => 'RSD',
                    'duration_minutes' => $service['duration_minutes'],
                    'buffer_before_minutes' => 0,
                    'buffer_after_minutes' => 0,
                    'is_active' => true,
                ],
            );
        }
    }
}
