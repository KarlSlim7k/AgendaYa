<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('nombre');
            $table->string('sitio_web')->nullable()->after('email');
            $table->string('calificacion_promedio', 3)->nullable()->after('logo_url');
            $table->unsignedInteger('total_resenas')->default(0)->after('calificacion_promedio');
            $table->index(['estado', 'categoria'], 'idx_businesses_discovery');
            $table->index('slug', 'idx_businesses_slug');
        });

        // Backfill slugs for existing businesses using id + nombre slugified
        $businesses = DB::table('businesses')->whereNull('slug')->get();
        $used = [];
        foreach ($businesses as $business) {
            $base = \Illuminate\Support\Str::slug($business->nombre);
            $slug = $base;
            $counter = 1;
            while (in_array($slug, $used, true) || DB::table('businesses')->where('slug', $slug)->exists()) {
                $slug = $base . '-' . $counter;
                $counter++;
            }
            $used[] = $slug;
            DB::table('businesses')->where('id', $business->id)->update(['slug' => $slug]);
        }

        Schema::table('businesses', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropIndex('idx_businesses_discovery');
            $table->dropIndex('idx_businesses_slug');
            $table->dropColumn(['slug', 'sitio_web', 'calificacion_promedio', 'total_resenas']);
        });
    }
};
