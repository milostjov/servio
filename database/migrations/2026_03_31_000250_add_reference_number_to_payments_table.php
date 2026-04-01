<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('reference_number', 32)->nullable()->after('reference')->index();
        });

        DB::table('payments')
            ->select(['id', 'ips_payload'])
            ->orderBy('id')
            ->chunkById(100, function ($payments) {
                foreach ($payments as $payment) {
                    $decoded = json_decode($payment->ips_payload ?? '', true);
                    $referenceNumber = data_get($decoded, 'data.RO');

                    if (is_string($referenceNumber) && $referenceNumber !== '') {
                        DB::table('payments')
                            ->where('id', $payment->id)
                            ->update(['reference_number' => $referenceNumber]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['reference_number']);
            $table->dropColumn('reference_number');
        });
    }
};