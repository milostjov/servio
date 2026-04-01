<?php

namespace Database\Seeders;

use App\Models\PaymentRecipient;
use Illuminate\Database\Seeder;

class PaymentRecipientSeeder extends Seeder
{
    public function run(): void
    {
        PaymentRecipient::query()->updateOrCreate(
            ['account_number' => '160-0000000000000-00'],
            [
                'name' => 'Glavni racun',
                'company_name' => 'Servio DOO Beograd',
                'address' => 'Bulevar kralja Aleksandra 1, Beograd',
                'account_number' => '160-0000000000000-00',
                'payment_code' => '289',
                'currency' => 'RSD',
                'purpose_prefix' => 'Rezervacija usluge',
                'is_default' => true,
                'is_active' => true,
            ],
        );
    }
}
