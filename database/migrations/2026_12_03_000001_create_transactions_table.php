<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * One transaction per order (the unique order_id is what stops duplicates). Customer
     * name and purchased items are NOT copied here: they come from the user and from the
     * order items, which already snapshot name and price. Restrict keeps history intact.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 30)->unique();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('payment_method', 20)->nullable()->index();
            $table->string('payment_reference', 100)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('additional_charges', 10, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('status_changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('created_at');
        });

        $this->backfill();
    }

    /** Give every order placed before this module existed its transaction. */
    private function backfill(): void
    {
        $map = ['delivered' => 'completed', 'cancelled' => 'cancelled'];

        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) use ($map) {
            foreach ($orders as $order) {
                $status = $map[$order->status] ?? 'pending';
                $fee = (float) ($order->shipping_fee ?? 0);

                DB::table('transactions')->insert([
                    'transaction_number' => 'TXN-'.date('Ymd', strtotime((string) $order->created_at)).'-'.strtoupper(Str::random(6)),
                    'order_id' => $order->id,
                    'user_id' => $order->user_id,
                    'payment_method' => $order->payment_method,
                    'status' => $status,
                    'subtotal' => max(0, (float) $order->total - $fee),
                    'additional_charges' => $fee,
                    'total' => $order->total,
                    'paid_at' => $status === 'completed' ? $order->updated_at : null,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->updated_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
