<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negotiations', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('suborder_id')->nullable()->constrained('suborders')->nullOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->json('selected_color')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('original_unit_price', 18, 4)->nullable();
            $table->decimal('proposed_unit_price', 18, 4)->nullable();
            $table->decimal('accepted_unit_price', 18, 4)->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('last_offer_by', 24)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->foreignId('converted_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['customer_id', 'status']);
            $table->index(['merchant_id', 'status']);
            $table->index(['store_id', 'status']);
            $table->index(['listing_id', 'status']);
        });

        Schema::create('negotiation_offers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('negotiation_id')->constrained('negotiations')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender_role', 24);
            $table->foreignId('listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->decimal('offered_unit_price', 18, 4);
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status', 24)->default('active');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['negotiation_id', 'status']);
        });

        Schema::create('negotiation_messages', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('negotiation_id')->constrained('negotiations')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender_role', 24);
            $table->text('body');
            $table->foreignId('attached_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('attached_suborder_id')->nullable()->constrained('suborders')->nullOnDelete();
            $table->foreignId('attached_listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['negotiation_id', 'created_at']);
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->foreignId('negotiation_id')->nullable()->after('selected_color')->constrained('negotiations')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreignId('negotiation_id')->nullable()->after('selected_color')->constrained('negotiations')->nullOnDelete();
            $table->string('pricing_source', 24)->default('catalog')->after('negotiation_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('negotiation_id');
            $table->dropColumn('pricing_source');
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('negotiation_id');
        });

        Schema::dropIfExists('negotiation_messages');
        Schema::dropIfExists('negotiation_offers');
        Schema::dropIfExists('negotiations');
    }
};
