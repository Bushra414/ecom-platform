<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_assignments', function (Blueprint $table): void {
            $table->string('pickup_code_hash')->nullable()->after('collection_notes');
            $table->text('pickup_code_encrypted')->nullable()->after('pickup_code_hash');
            $table->timestamp('pickup_code_verified_at')->nullable()->after('pickup_code_encrypted');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_assignments', function (Blueprint $table): void {
            $table->dropColumn([
                'pickup_code_hash',
                'pickup_code_encrypted',
                'pickup_code_verified_at',
            ]);
        });
    }
};
