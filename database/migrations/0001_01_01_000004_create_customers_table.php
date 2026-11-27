<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->foreignId('area_id')->nullable()->constrained()->onDelete('set null');
            $table->string('name');
            $table->string('phone')->unique();
            $table->string('address_room')->nullable();
            $table->decimal('current_due_amount', 10, 2)->default(0);
            $table->integer('pending_empty_jars')->default(0);
            $table->integer('max_jars_allowed')->nullable();
            $table->uuid('portal_token')->unique();
            $table->boolean('is_paused')->default(false);
            $table->timestamp('pause_until')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'is_paused']);
            $table->index(['vendor_id', 'area_id']);
            $table->index('portal_token');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
