<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('customer_city')->nullable()->after('customer_phone');
            $table->string('customer_municipality')->nullable()->after('customer_city');
            $table->string('customer_street')->nullable()->after('customer_municipality');
            $table->string('customer_street_number', 32)->nullable()->after('customer_street');
            $table->string('customer_apartment_number', 32)->nullable()->after('customer_street_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'customer_city',
                'customer_municipality',
                'customer_street',
                'customer_street_number',
                'customer_apartment_number',
            ]);
        });
    }
};
