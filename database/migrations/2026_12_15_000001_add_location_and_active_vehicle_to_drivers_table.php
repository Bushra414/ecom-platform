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
        Schema::table('drivers', function (Blueprint $table): void {
            $table->decimal('current_lat', 10, 7)->nullable()->after('availability_status');
            $table->decimal('current_lng', 10, 7)->nullable()->after('current_lat');
            $table->decimal('location_accuracy_m', 8, 2)->nullable()->after('current_lng');
            $table->timestamp('last_location_at')->nullable()->after('location_accuracy_m');
            $table->foreignId('active_vehicle_id')->nullable()->after('last_location_at')
                ->constrained('driver_vehicles')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('active_vehicle_id');
            $table->dropColumn([
                'current_lat',
                'current_lng',
                'location_accuracy_m',
                'last_location_at',
            ]);
        });
    }
};
