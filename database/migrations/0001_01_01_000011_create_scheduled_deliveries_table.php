<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->foreignId('subscription_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->integer('quantity');
            $table->date('scheduled_date');
            $table->string('preferred_slot')->comment('Morning | Evening');
            $table->string('status')->default('pending')->comment('pending | delivered | skipped | cancelled');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'scheduled_date', 'status']);
            $table->index(['vendor_id', 'customer_id']);
            $table->index('subscription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_deliveries');
    }
};
