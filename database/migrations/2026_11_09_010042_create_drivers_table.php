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
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('national_id')->unique();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->string('photo_key')->nullable();
            $table->string('license_number');
            $table->date('license_expiry')->nullable();
            $table->string('national_id_front_key')->nullable();
            $table->string('national_id_back_key')->nullable();
            $table->string('license_front_key')->nullable();
            $table->string('license_back_key')->nullable();
            $table->string('verification_status', 32)->default('pending'); // pending, verified, rejected, suspended
            $table->string('account_status', 32)->default('active'); // active, suspended, deactivated
            $table->boolean('created_by_admin')->default(true);
            $table->text('admin_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verification_status', 'account_status']);
            $table->index('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drivers');
    }
};
