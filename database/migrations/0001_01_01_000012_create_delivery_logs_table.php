<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('scheduled_delivery_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('logged_by_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->unsignedInteger('full_jars_delivered')->default(0);
            $table->unsignedInteger('empty_jars_returned')->default(0);
            $table->decimal('amount_billed', 10, 2)->default(0);
            $table->decimal('amount_collected_cash', 10, 2)->default(0);
            $table->date('delivery_date');
            $table->string('status')->default('delivered')->comment('delivered | not_available | refused | skipped');
            $table->text('notes')->nullable();
            $table->string('photo_proof')->nullable();
            $table->decimal('gps_lat', 10, 8)->nullable();
            $table->decimal('gps_lng', 11, 8)->nullable();
            $table->timestamps();

            $table->index(['vendor_id', 'delivery_date']);
            $table->index(['vendor_id', 'customer_id']);
            $table->index(['vendor_id', 'status']);
            $table->index('logged_by_user_id');
            $table->index('scheduled_delivery_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_logs');
    }
};
