<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlements', function (Blueprint $table): void {
            $table->string('period_key', 40)->nullable()->after('batch_number');
            $table->string('payout_method', 32)->nullable()->after('payout_reference');
            $table->string('payout_destination_snapshot', 191)->nullable()->after('payout_method');
            $table->date('scheduled_for')->nullable()->after('period_end');
            $table->text('failure_reason')->nullable()->after('rejection_reason');
            $table->unsignedSmallInteger('attempt_count')->default(0)->after('failure_reason');
            $table->text('held_reason')->nullable()->after('attempt_count');
            $table->foreignId('held_by')->nullable()->after('held_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('held_at')->nullable()->after('held_by');

            $table->unique(['merchant_id', 'period_key'], 'settlements_merchant_period_unique');
            $table->index(['scheduled_for', 'status'], 'settlements_scheduled_status_idx');
        });

        Schema::table('merchants', function (Blueprint $table): void {
            $table->string('preferred_payout_method', 32)->default('cash')->after('status');
            $table->text('payout_instapay_encrypted')->nullable()->after('preferred_payout_method');
            $table->string('payout_bank_name', 120)->nullable()->after('payout_instapay_encrypted');
            $table->string('payout_bank_account_holder', 160)->nullable()->after('payout_bank_name');
            $table->text('payout_bank_account_encrypted')->nullable()->after('payout_bank_account_holder');
        });

        Schema::create('settlement_payout_attempts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('settlement_id')->constrained('settlements')->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt_number');
            $table->string('payout_method', 32);
            $table->unsignedBigInteger('amount_piasters');
            $table->string('status', 24)->index(); // processing|paid|failed
            $table->string('payout_reference', 128)->nullable();
            $table->text('failure_reason')->nullable();
            $table->foreignId('attempted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('attempted_at');
            $table->timestamps();

            $table->unique(['settlement_id', 'attempt_number'], 'settlement_payout_attempt_unique');
        });

        Schema::create('payout_holidays', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->string('name_en', 120);
            $table->string('name_ar', 120);
            $table->boolean('is_recurring_annual')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payout_holidays');
        Schema::dropIfExists('settlement_payout_attempts');

        Schema::table('merchants', function (Blueprint $table): void {
            $table->dropColumn([
                'preferred_payout_method',
                'payout_instapay_encrypted',
                'payout_bank_name',
                'payout_bank_account_holder',
                'payout_bank_account_encrypted',
            ]);
        });

        Schema::table('settlements', function (Blueprint $table): void {
            $table->dropUnique('settlements_merchant_period_unique');
            $table->dropIndex('settlements_scheduled_status_idx');
            $table->dropConstrainedForeignId('held_by');
            $table->dropColumn([
                'period_key',
                'payout_method',
                'payout_destination_snapshot',
                'scheduled_for',
                'failure_reason',
                'attempt_count',
                'held_reason',
                'held_at',
            ]);
        });
    }
};
