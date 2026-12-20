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
        if (! Schema::hasColumn('site_settings', 'turnstile_site_key')) {
            $hasGithubToken = Schema::hasColumn('site_settings', 'github_token');

            Schema::table('site_settings', function (Blueprint $table) use ($hasGithubToken) {
                $column = $table->string('turnstile_site_key')->nullable();
                if ($hasGithubToken) {
                    $column->after('github_token');
                }
            });
        }

        if (! Schema::hasColumn('site_settings', 'turnstile_secret_key')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->string('turnstile_secret_key')->nullable()->after('turnstile_site_key');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = array_values(array_filter(
            ['turnstile_site_key', 'turnstile_secret_key'],
            fn ($col) => Schema::hasColumn('site_settings', $col)
        ));

        if (! empty($columns)) {
            Schema::table('site_settings', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
