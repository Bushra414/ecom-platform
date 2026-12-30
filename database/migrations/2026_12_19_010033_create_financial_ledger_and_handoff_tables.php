<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->string('category', 24); // asset|liability|revenue|expense|equity
            $table->string('owner_type', 64)->nullable();
            $table->unsignedBigInteger('owner_id')->nullable();
            $table->char('currency', 3)->default('EGP');
            $table->timestamps();

            $table->index(['category', 'currency']);
            $table->index(['owner_type', 'owner_id']);
        });

        Schema::create('ledger_transactions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('reference', 64)->unique();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->string('event_type', 48)->index();
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('reverses_transaction_id')->nullable()->constrained('ledger_transactions')->restrictOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at');
            $table->json('metadata_json')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['source_type', 'source_id']);
            $table->index('posted_at');
        });

        Schema::create('ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ledger_transaction_id')->constrained('ledger_transactions')->restrictOnDelete();
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->string('direction', 8); // debit|credit
            $table->unsignedBigInteger('amount_piasters');
            $table->char('currency', 3)->default('EGP');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ledger_account_id', 'direction']);
            $table->index('ledger_transaction_id');
        });

        Schema::table('delivery_transactions', function (Blueprint $table): void {
            $table->foreignId('delivery_assignment_id')->nullable()->after('driver_id')->constrained('delivery_assignments')->nullOnDelete();
            $table->unsignedBigInteger('expected_cod_piasters')->nullable()->after('cash_handed_over');
            $table->unsignedBigInteger('actual_cod_piasters')->nullable()->after('expected_cod_piasters');
            $table->unsignedBigInteger('base_pay_piasters')->nullable()->after('actual_cod_piasters');
            $table->unsignedBigInteger('distance_pay_piasters')->nullable()->after('base_pay_piasters');
            $table->unsignedBigInteger('extra_pickup_pay_piasters')->nullable()->after('distance_pay_piasters');
            $table->decimal('route_distance_km', 8, 3)->nullable()->after('extra_pickup_pay_piasters');
            $table->unsignedSmallInteger('pickup_count')->default(1)->after('route_distance_km');
            $table->json('rate_snapshot_json')->nullable()->after('pickup_count');
            $table->string('handoff_status', 24)->default('outstanding')->after('reconciliation_status')->index();
        });

        Schema::table('driver_reconciliations', function (Blueprint $table): void {
            $table->unsignedBigInteger('expected_amount_piasters')->nullable()->after('net_balance');
            $table->unsignedBigInteger('actual_received_piasters')->nullable()->after('expected_amount_piasters');
            $table->bigInteger('difference_piasters')->nullable()->after('actual_received_piasters');
            $table->string('handoff_type', 24)->nullable()->after('status'); // exact|partial|shortage|surplus
            $table->string('handoff_code', 32)->nullable()->unique()->after('handoff_type');
            $table->string('receipt_reference', 64)->nullable()->unique()->after('handoff_code');
            $table->string('meeting_location', 255)->nullable()->after('receipt_reference');
            $table->json('denomination_json')->nullable()->after('meeting_location');
        });

        Schema::create('driver_handoff_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('driver_reconciliation_id')->constrained('driver_reconciliations')->cascadeOnDelete();
            $table->foreignId('delivery_transaction_id')->constrained('delivery_transactions')->restrictOnDelete();
            $table->unsignedBigInteger('allocated_piasters');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['driver_reconciliation_id', 'delivery_transaction_id'], 'handoff_alloc_unique');
            $table->index('delivery_transaction_id');
        });

        Schema::create('financial_discrepancies', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('type', 32)->index(); // cash_shortage|cash_surplus|driver_payout_failed|merchant_payout_failed
            $table->string('source_type', 64);
            $table->unsignedBigInteger('source_id');
            $table->unsignedBigInteger('amount_piasters');
            $table->char('currency', 3)->default('EGP');
            $table->string('status', 24)->default('open')->index(); // open|investigating|resolved
            $table->text('reason')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_discrepancies');
        Schema::dropIfExists('driver_handoff_allocations');

        Schema::table('driver_reconciliations', function (Blueprint $table): void {
            $table->dropUnique(['handoff_code']);
            $table->dropUnique(['receipt_reference']);
            $table->dropColumn([
                'expected_amount_piasters',
                'actual_received_piasters',
                'difference_piasters',
                'handoff_type',
                'handoff_code',
                'receipt_reference',
                'meeting_location',
                'denomination_json',
            ]);
        });

        Schema::table('delivery_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('delivery_assignment_id');
            $table->dropIndex(['handoff_status']);
            $table->dropColumn([
                'expected_cod_piasters',
                'actual_cod_piasters',
                'base_pay_piasters',
                'distance_pay_piasters',
                'extra_pickup_pay_piasters',
                'route_distance_km',
                'pickup_count',
                'rate_snapshot_json',
                'handoff_status',
            ]);
        });

        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_transactions');
        Schema::dropIfExists('ledger_accounts');
    }
};
