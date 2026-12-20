<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_orders')) {
            Schema::create('payment_orders', function (Blueprint $table) {
                $table->id();
                $table->string('external_id')->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('plan_id');
                $table->string('cycle', 20);
                $table->decimal('amount', 15, 2);
                $table->string('provider', 20)->nullable();
                $table->string('status', 20)->default('pending');
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_orders');
    }
};
