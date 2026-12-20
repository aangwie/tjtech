<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('scheduled_messages', 'batch_number')) {
            Schema::table('scheduled_messages', function (Blueprint $table) {
                $table->integer('batch_number')->nullable()->after('total_count');
            });
        }

        if (! Schema::hasColumn('scheduled_messages', 'total_batches')) {
            Schema::table('scheduled_messages', function (Blueprint $table) {
                $table->integer('total_batches')->nullable()->after('batch_number');
            });
        }
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['batch_number', 'total_batches'],
            fn ($col) => Schema::hasColumn('scheduled_messages', $col)
        ));

        if (! empty($columns)) {
            Schema::table('scheduled_messages', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
