<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->string('name')->comment('e.g. 20L Jar, 1L Bottle Case, Dispenser');
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_returnable')->default(true);
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['vendor_id', 'is_active']);
            $table->index('is_returnable');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
