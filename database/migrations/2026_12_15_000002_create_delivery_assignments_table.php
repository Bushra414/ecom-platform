<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_assignments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('suborder_id')->constrained('suborders')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->foreignId('driver_vehicle_id')->nullable()->constrained('driver_vehicles')->nullOnDelete();
            $table->string('status', 32)->default('offered')->index();
            $table->unsignedTinyInteger('ring')->default(1);
            $table->decimal('distance_to_pickup_km', 8, 3)->default(0);
            $table->decimal('estimated_compensation', 10, 2)->default(0);
            $table->decimal('cash_to_collect', 10, 2)->default(0);
            $table->string('idempotency_key', 64)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('arrived_pickup_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('arrived_destination_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->text('collection_notes')->nullable();
            $table->timestamps();

            $table->index(['driver_id', 'status']);
            $table->index(['suborder_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_assignments');
    }
};
