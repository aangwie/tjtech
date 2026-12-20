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
        if (! Schema::hasColumn('site_settings', 'turnstile_enabled')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->boolean('turnstile_enabled')->default(false)->after('turnstile_secret_key');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'turnstile_enabled')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->dropColumn('turnstile_enabled');
            });
        }
    }
};
