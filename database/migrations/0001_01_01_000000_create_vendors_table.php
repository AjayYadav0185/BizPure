<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('upi_id')->nullable();
            $table->decimal('default_jar_price', 10, 2)->default(0);
            $table->integer('coin_balance')->default(0);
            $table->boolean('is_active')->default(true);
            $table->time('cutoff_time')->default('21:00')->comment('Changes for tomorrow allowed until this time');
            $table->integer('ageing_days')->default(7)->comment('Jars older than this many days are high risk');
            $table->decimal('deposit_per_jar', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['phone', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
    }
};
