<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jar_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->string('location')->comment('godown | with_customers | on_vehicles | damaged | lost_written_off');
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->unique(['vendor_id', 'location']);
            $table->index('location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jar_inventory');
    }
};
