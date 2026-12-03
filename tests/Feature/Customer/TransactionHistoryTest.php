<?php

namespace Tests\Feature\Customer;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function transactionFor($user, array $attrs = []): Transaction
    {
        $order = Order::factory()->create(['user_id' => $user->id]);
        $order->items()->create(['name' => 'Fresh Mango', 'unit_price' => 50, 'quantity' => 2]);

        return Transaction::factory()->create(['order_id' => $order->id] + $attrs);
    }

    public function test_customer_sees_only_their_own_transactions(): void
    {
        $me = $this->makeCustomer();
        $mine = $this->transactionFor($me);
        $theirs = $this->transactionFor($this->makeCustomer());

        $this->actingAs($me)->get(route('transactions.index'))
            ->assertOk()->assertSee($mine->transaction_number)->assertDontSee($theirs->transaction_number);
    }

    public function test_customer_sees_receipt_for_own_transaction_only(): void
    {
        $me = $this->makeCustomer();
        $mine = $this->transactionFor($me, ['status' => 'completed']);
        $theirs = $this->transactionFor($this->makeCustomer());

        $this->actingAs($me)->get(route('transactions.show', $mine))
            ->assertOk()->assertSee($mine->transaction_number)->assertSee('Fresh Mango')->assertSee('Completed')->assertSee('Print receipt');
        $this->actingAs($me)->get(route('transactions.show', $theirs))->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $t = $this->transactionFor($this->makeCustomer());

        $this->get(route('transactions.index'))->assertRedirect(route('login'));
        $this->get(route('transactions.show', $t))->assertRedirect(route('login'));
    }

    public function test_admins_may_open_any_receipt(): void
    {
        $t = $this->transactionFor($this->makeCustomer());

        $this->actingAs($this->makeAdmin())->get(route('transactions.show', $t))->assertOk();
    }

    public function test_empty_state(): void
    {
        $this->actingAs($this->makeCustomer())->get(route('transactions.index'))->assertOk()->assertSee('You have no transactions yet.');
    }
}
