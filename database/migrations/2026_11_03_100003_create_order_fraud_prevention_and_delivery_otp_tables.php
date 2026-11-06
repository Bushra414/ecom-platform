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
        Schema::table('suborders', function (Blueprint $table) {
            $table->char('delivery_otp', 6)->nullable()->after('pickup_code');
            $table->timestamp('delivery_otp_verified_at')->nullable()->after('delivery_otp');
            $table->json('delivery_proof_media')->nullable()->after('delivery_otp_verified_at');
            $table->timestamp('cancelled_at')->nullable()->after('notes');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable()->after('cancelled_by');
        });

        Schema::create('suborder_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suborder_id')->constrained('suborders')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_type', 32)->default('system'); // customer|merchant|courier|admin|system
            $table->text('notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['suborder_id', 'created_at']);
        });

        Schema::table('refund_requests', function (Blueprint $table) {
            $table->string('merchant_response', 32)->default('pending')->after('status'); // pending|accepted|contested
            $table->text('merchant_notes')->nullable()->after('merchant_response');
            $table->json('merchant_evidence_media')->nullable()->after('merchant_notes');
            $table->timestamp('contested_at')->nullable()->after('merchant_evidence_media');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('refund_requests', function (Blueprint $table) {
            $table->dropColumn(['merchant_response', 'merchant_notes', 'merchant_evidence_media', 'contested_at']);
        });

        Schema::dropIfExists('suborder_status_history');

        Schema::table('suborders', function (Blueprint $table) {
            $table->dropForeign(['cancelled_by']);
            $table->dropColumn([
                'delivery_otp',
                'delivery_otp_verified_at',
                'delivery_proof_media',
                'cancelled_at',
                'cancelled_by',
                'cancellation_reason',
            ]);
        });
    }
};
