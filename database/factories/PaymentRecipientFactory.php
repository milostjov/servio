<?php

namespace Database\Factories;

use App\Models\PaymentRecipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentRecipient>
 */
class PaymentRecipientFactory extends Factory
{
    protected $model = PaymentRecipient::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' primanja',
            'company_name' => fake()->company(),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'account_number' => fake()->numerify('###-#############-##'),
            'payment_code' => '289',
            'currency' => 'RSD',
            'purpose_prefix' => 'Rezervacija usluge',
            'is_default' => false,
            'is_active' => true,
        ];
    }
}
