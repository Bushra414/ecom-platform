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
        Schema::table('stores', function (Blueprint $table) {
            $table->foreignId('store_type_id')->nullable()->after('market_id')->constrained('store_types')->nullOnDelete();
            $table->string('verification_status', 32)->default('draft')->after('status'); // draft|pending_verification|under_review|verified|rejected|suspended
            $table->foreignId('governorate_id')->nullable()->after('store_type_id')->constrained('governorates')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->after('governorate_id')->constrained('cities')->nullOnDelete();
            $table->string('district')->nullable()->after('city_id');
            $table->string('logo_key')->nullable()->after('whatsapp_phone');
            $table->string('storefront_photo_key')->nullable()->after('logo_key');
            $table->string('interior_photo_key')->nullable()->after('storefront_photo_key');
            $table->string('license_document_key')->nullable()->after('interior_photo_key'); // Commercial register doc key
            $table->text('rejection_reason')->nullable()->after('license_document_key');

            $table->index(['store_type_id', 'verification_status']);
            $table->index('verification_status');
        });

        Schema::create('store_verification_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 32); // verified|rejected|needs_changes
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('store_verification_reviews');

        Schema::table('stores', function (Blueprint $table) {
            $table->dropForeign(['store_type_id']);
            $table->dropForeign(['governorate_id']);
            $table->dropForeign(['city_id']);
            $table->dropColumn([
                'store_type_id',
                'verification_status',
                'governorate_id',
                'city_id',
                'district',
                'logo_key',
                'storefront_photo_key',
                'interior_photo_key',
                'license_document_key',
                'rejection_reason',
            ]);
        });
    }
};
