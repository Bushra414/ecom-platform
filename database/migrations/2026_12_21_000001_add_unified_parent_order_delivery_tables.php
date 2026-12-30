<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('delivery_otp_hash')->nullable()->after('payment_status');
            $table->text('delivery_otp_encrypted')->nullable()->after('delivery_otp_hash');
            $table->timestamp('delivery_otp_verified_at')->nullable()->after('delivery_otp_encrypted');
        });

        Schema::table('delivery_assignments', function (Blueprint $table): void {
            $table->foreignId('order_id')->nullable()->after('public_id')->constrained('orders')->cascadeOnDelete();
            $table->index(['order_id', 'status'], 'delivery_assignments_order_status_idx');
        });

        Schema::create('delivery_assignment_stops', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('delivery_assignment_id')->constrained('delivery_assignments')->cascadeOnDelete();
            $table->foreignId('suborder_id')->constrained('suborders')->cascadeOnDelete();
            $table->unsignedSmallInteger('stop_sequence')->default(1);
            $table->string('status', 24)->default('pending')->index(); // pending|collected|cancelled
            $table->string('pickup_code_hash')->nullable();
            $table->text('pickup_code_encrypted')->nullable();
            $table->timestamp('pickup_code_verified_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['delivery_assignment_id', 'suborder_id'], 'delivery_assignment_stops_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_assignment_stops');

        Schema::table('delivery_assignments', function (Blueprint $table): void {
            $table->dropForeign(['order_id']);
            $table->dropIndex('delivery_assignments_order_status_idx');
            $table->dropColumn('order_id');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'delivery_otp_hash',
                'delivery_otp_encrypted',
                'delivery_otp_verified_at',
            ]);
        });
    }
};
