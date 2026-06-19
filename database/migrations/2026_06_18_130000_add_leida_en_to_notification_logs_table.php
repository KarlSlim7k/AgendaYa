<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->timestamp('leida_en')->nullable()->after('ultimo_intento');
            $table->index(['user_id', 'leida_en'], 'idx_notif_user_read');
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex('idx_notif_user_read');
            $table->dropColumn('leida_en');
        });
    }
};
