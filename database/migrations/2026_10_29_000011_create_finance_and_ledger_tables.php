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
        Schema::create('refund_requests', function (Blueprint $table): void {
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
            $table->string('merchant_response', 32)->default('pending'); // pending|accepted|contested
            $table->text('merchant_notes')->nullable();
            $table->json('merchant_evidence_media')->nullable();
            $table->timestamp('contested_at')->nullable();
            $table->json('evidence_media')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['merchant_id', 'status']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('settlements', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->string('batch_number', 32)->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('gross_sales', 18, 4);
            $table->decimal('commission_fee', 18, 4);
            $table->decimal('gateway_fee', 18, 4);
            $table->decimal('refund_adjustments', 18, 4)->default(0);
            $table->decimal('manual_adjustments', 18, 4)->default(0);
            $table->text('adjustment_notes')->nullable();
            $table->decimal('net_payout', 18, 4);
            $table->string('status', 32)->default('pending'); // pending|processing|paid|on_hold
            $table->string('payout_reference', 128)->nullable();
            $table->json('bank_details')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'status']);
            $table->index(['status', 'period_end']);
        });

        Schema::create('platform_commission_configs', function (Blueprint $table): void {
            $table->id();
            $table->string('scope_type', 32)->default('global'); // global|category|merchant|store
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->decimal('percentage_rate', 5, 2)->default(10.00); // e.g. 10.00%
            $table->decimal('fixed_fee', 18, 4)->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['scope_type', 'scope_id', 'is_active']);
        });

        Schema::create('merchant_financial_ledgers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->foreignId('suborder_id')->nullable()->constrained('suborders')->nullOnDelete();
            $table->foreignId('settlement_id')->nullable()->constrained('settlements')->nullOnDelete();
            $table->foreignId('refund_request_id')->nullable()->constrained('refund_requests')->nullOnDelete();
            $table->string('entry_type', 32); // order_credit|commission_obligation|commission_reversal|refund_debit|settlement_payout|settlement_cod_collection|adjustment
            $table->string('payment_method', 32)->default('cash_on_delivery');
            $table->decimal('gross_amount', 18, 4)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->decimal('commission_amount', 18, 4)->default(0);
            $table->decimal('net_merchant_amount', 18, 4)->default(0);
            $table->decimal('running_balance_net', 18, 4)->default(0); // platform payable to merchant
            $table->decimal('running_balance_cod_debt', 18, 4)->default(0); // merchant debt to platform for COD commission
            $table->string('description_ar')->nullable();
            $table->string('description_en')->nullable();
            $table->string('reference_id', 64)->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'created_at']);
            $table->index(['store_id', 'entry_type']);
            $table->index(['suborder_id', 'entry_type']);
        });

        Schema::create('delivery_transactions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('suborder_id')->nullable()->constrained('suborders')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->decimal('gross_delivery_cost', 18, 4)->default(0);
            $table->decimal('platform_subsidy', 18, 4)->default(0);
            $table->decimal('customer_contribution', 18, 4)->default(0);
            $table->decimal('driver_compensation', 18, 4)->default(0);
            $table->decimal('cash_collected', 18, 4)->default(0);
            $table->decimal('cash_handed_over', 18, 4)->default(0);
            $table->decimal('adjustment_amount', 18, 4)->default(0);
            $table->text('adjustment_reason')->nullable();
            $table->string('reconciliation_status', 32)->default('pending')->index(); // pending|reconciled
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->index(['driver_id', 'reconciliation_status']);
        });

        Schema::create('driver_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('total_compensation', 18, 4)->default(0);
            $table->decimal('total_cash_collected', 18, 4)->default(0);
            $table->decimal('total_cash_handed_over', 18, 4)->default(0);
            $table->decimal('net_balance', 18, 4)->default(0);
            $table->string('status', 32)->default('completed');
            $table->text('notes')->nullable();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->index(['driver_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('driver_reconciliations');
        Schema::dropIfExists('delivery_transactions');
        Schema::dropIfExists('merchant_financial_ledgers');
        Schema::dropIfExists('platform_commission_configs');
        Schema::dropIfExists('settlements');
        Schema::dropIfExists('refund_requests');
    }
};
