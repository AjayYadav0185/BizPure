<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->integer('quantity_per_delivery')->default(1);
            $table->string('frequency_type')->comment('daily | alternate_days | specific_weekdays | every_n_days | weekly | monthly_dates');
            $table->json('weekdays')->nullable();
            $table->integer('interval_days')->nullable();
            $table->json('monthly_dates')->nullable();
            $table->string('preferred_slot')->comment('Morning | Evening');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status')->default('active')->comment('active | paused | cancelled');
            $table->date('pause_from')->nullable();
            $table->date('pause_until')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status']);
            $table->index(['vendor_id', 'customer_id']);
            $table->index(['vendor_id', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
