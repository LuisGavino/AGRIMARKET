<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_name')->nullable();
            $table->string('shipping_address')->nullable();
            $table->string('shipping_phone', 30)->nullable();
            $table->string('buyer_note', 500)->nullable();
            $table->boolean('wants_receipt')->default(false);
            $table->string('payment_method', 20)->nullable();
            $table->decimal('shipping_fee', 10, 2)->default(0);
            // Only orders that took stock give it back when cancelled.
            $table->boolean('stock_deducted')->default(false);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('change');
            $table->unsignedInteger('quantity_after');
            $table->string('reason', 50);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'shipping_name', 'shipping_address', 'shipping_phone', 'buyer_note',
                'wants_receipt', 'payment_method', 'shipping_fee', 'stock_deducted',
            ]);
        });
    }
};
