<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('is_draft')->default(false)->after('order_type');
            $table->string('draft_label', 80)->nullable()->after('is_draft');
            $table->string('address', 255)->nullable()->after('customer_phone');
            $table->decimal('distance_km', 6, 2)->default(0)->after('address');
            $table->unsignedInteger('shipping_fee')->default(0)->after('distance_km');

            $table->index(['is_draft', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['is_draft', 'status']);
            $table->dropColumn(['is_draft', 'draft_label', 'address', 'distance_km', 'shipping_fee']);
        });
    }
};
