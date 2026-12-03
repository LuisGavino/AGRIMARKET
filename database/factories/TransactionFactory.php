<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Transaction> */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'transaction_number' => 'TXN-'.date('Ymd').'-'.strtoupper(Str::random(6)),
            'order_id' => Order::factory(),
            'user_id' => fn (array $attrs) => Order::find($attrs['order_id'])->user_id,
            'payment_method' => 'cod',
            'status' => 'pending',
            'subtotal' => 100,
            'additional_charges' => 150,
            'total' => 250,
        ];
    }
}
