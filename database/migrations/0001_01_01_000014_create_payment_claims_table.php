<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->string('upi_ref')->nullable();
            $table->string('screenshot')->nullable();
            $table->string('status')->default('pending')->comment('pending | approved | rejected');
            $table->string('rejection_reason')->nullable();
            $table->timestamp('claimed_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'status']);
            $table->index(['vendor_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_claims');
    }
};
