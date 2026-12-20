<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('devices') && ! Schema::hasColumn('devices', 'admin_id')) {
            Schema::table('devices', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_id')->nullable()->after('id')->index();
            });
        }

        if (Schema::hasTable('device_relations') && ! Schema::hasColumn('device_relations', 'admin_id')) {
            Schema::table('device_relations', function (Blueprint $table) {
                $table->unsignedBigInteger('admin_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('devices') && Schema::hasColumn('devices', 'admin_id')) {
            Schema::table('devices', function (Blueprint $table) {
                $table->dropColumn('admin_id');
            });
        }

        if (Schema::hasTable('device_relations') && Schema::hasColumn('device_relations', 'admin_id')) {
            Schema::table('device_relations', function (Blueprint $table) {
                $table->dropColumn('admin_id');
            });
        }
    }
};
