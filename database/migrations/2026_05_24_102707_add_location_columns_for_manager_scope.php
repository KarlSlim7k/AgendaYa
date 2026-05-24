<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('location_id')->nullable()->after('business_id')
                ->constrained('business_locations')->nullOnDelete();
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->foreignId('business_location_id')->nullable()->after('business_id')
                ->constrained('business_locations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropColumn('location_id');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropForeign(['business_location_id']);
            $table->dropColumn('business_location_id');
        });
    }
};
