<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_type', 32); // restock|sale|reservation|release|damaged|recount|return
            $table->integer('quantity_before');
            $table->integer('quantity_delta');
            $table->integer('quantity_after');
            $table->string('reason')->nullable();
            $table->string('reference_id', 64)->nullable();
            $table->string('reference_type', 64)->nullable();
            $table->timestamps();

            $table->index(['listing_id', 'created_at']);
            $table->index(['store_id', 'created_at']);
            $table->index(['merchant_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
