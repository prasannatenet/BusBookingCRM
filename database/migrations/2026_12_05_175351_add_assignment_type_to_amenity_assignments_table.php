<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('amenity_assignments', function (Blueprint $table): void {
            $table->index('amenity_id', 'amenity_assignments_amenity_id_index');
            $table->dropUnique('amenity_assignment_unique');
            $table->string('assignment_type', 40)->default('amenity');
            $table->unique(
                ['amenitable_type', 'amenitable_id', 'assignment_type', 'amenity_id'],
                'amenity_assignment_type_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('amenity_assignments')
            ->where('assignment_type', 'package_inclusion')
            ->delete();

        Schema::table('amenity_assignments', function (Blueprint $table): void {
            $table->dropUnique('amenity_assignment_type_unique');
            $table->dropColumn('assignment_type');
            $table->unique(
                ['amenity_id', 'amenitable_type', 'amenitable_id'],
                'amenity_assignment_unique',
            );
            $table->dropIndex('amenity_assignments_amenity_id_index');
        });
    }
};
