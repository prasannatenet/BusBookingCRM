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
        if (Schema::hasTable('smtp_configurations') && ! Schema::hasColumn('smtp_configurations', 'last_successful_test_at')) {
            Schema::table('smtp_configurations', function (Blueprint $table): void {
                $table->timestamp('last_successful_test_at')->nullable()->after('last_tested_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('smtp_configurations') && Schema::hasColumn('smtp_configurations', 'last_successful_test_at')) {
            Schema::table('smtp_configurations', function (Blueprint $table): void {
                $table->dropColumn('last_successful_test_at');
            });
        }
    }
};
