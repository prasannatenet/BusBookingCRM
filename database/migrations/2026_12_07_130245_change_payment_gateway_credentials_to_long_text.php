<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table): void {
            $table->longText('credentials')->nullable()->change();
        });

        foreach (DB::table('payment_gateways')->whereNotNull('credentials')->orderBy('id')->cursor() as $gateway) {
            $credentials = json_decode($gateway->credentials, true);

            if (! is_array($credentials)) {
                continue;
            }

            DB::table('payment_gateways')->where('id', $gateway->id)->update([
                'credentials' => Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Encrypted credential strings are not valid JSON documents, so the column must remain text.
    }
};
