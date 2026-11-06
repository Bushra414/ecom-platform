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
        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('suborder_id')->constrained('suborders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('reason', 64);
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 4);
            $table->string('status', 32)->default('pending'); // pending|under_review|approved|rejected
            $table->json('evidence_media')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['merchant_id', 'status']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('batch_number', 32)->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('gross_sales', 18, 4);
            $table->decimal('commission_fee', 18, 4);
            $table->decimal('gateway_fee', 18, 4);
            $table->decimal('net_payout', 18, 4);
            $table->string('status', 32)->default('pending'); // pending|processing|paid|on_hold
            $table->string('payout_reference', 128)->nullable();
            $table->json('bank_details')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'status']);
            $table->index(['status', 'period_end']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('refund_requests');
    }
};
