<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->date('date');
            $table->unsignedInteger('load_out_full_jars')->default(0);
            $table->unsignedInteger('load_in_empty_jars')->default(0);
            $table->unsignedInteger('load_in_unsold_full_jars')->default(0);
            $table->decimal('cash_in_hand', 10, 2)->default(0);
            $table->string('status')->default('open')->comment('open | closed | approved');
            $table->integer('shortage_jars')->default(0);
            $table->decimal('shortage_cash', 10, 2)->default(0);
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'user_id', 'date']);
            $table->index(['vendor_id', 'date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_reconciliations');
    }
};
