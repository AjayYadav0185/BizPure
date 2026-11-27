<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->integer('quantity')->default(1);
            $table->string('preferred_slot')->comment('Morning | Evening');
            $table->date('requested_date');
            $table->string('status')->default('pending')->comment('pending | fulfilled | cancelled');
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status']);
            $table->index(['vendor_id', 'customer_id']);
            $table->index('requested_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_orders');
    }
};
