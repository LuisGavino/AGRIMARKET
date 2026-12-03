<?php

namespace Tests\Feature\Admin;

use App\Models\Listing;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionManagementTest extends TestCase
{
    use RefreshDatabase;

    private array $details = ['full_name' => 'Juan Cruz', 'address' => 'Surigao City', 'phone' => '09123456789', 'payment_method' => 'cod'];

    /** Place a real order through checkout and return its transaction. */
    private function checkout(array $details = [], int $qty = 2, string $price = '100.00'): Transaction
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['name' => 'Green Apple', 'price' => $price, 'quantity' => 10]);
        $me->wishlistItems()->create(['listing_id' => $listing->id, 'quantity' => $qty]);
        $this->actingAs($me)->post(route('checkout.store'), $details + $this->details)->assertSessionHasNoErrors();

        return Transaction::latest('id')->firstOrFail();
    }

    public function test_checkout_records_one_transaction_with_correct_amounts(): void
    {
        $t = $this->checkout();
        $order = Order::firstOrFail();

        $this->assertSame($order->id, $t->order_id);
        $this->assertSame($order->user_id, $t->user_id);
        $this->assertSame('pending', $t->status);
        $this->assertSame('cod', $t->payment_method);
        $this->assertEquals(200, $t->subtotal);
        $this->assertEquals(150, $t->additional_charges);
        $this->assertEquals(350, $t->total);
        $this->assertMatchesRegularExpression('/^TXN-\d{8}-[A-Z0-9]{6}$/', $t->transaction_number);
    }

    public function test_failed_checkout_and_repeated_submit_do_not_create_extra_transactions(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['quantity' => 1]);
        $me->wishlistItems()->create(['listing_id' => $listing->id, 'quantity' => 1]);
        $this->actingAs($me);

        $this->post(route('checkout.store'), ['payment_method' => 'cod'])->assertSessionHasErrors();
        $this->assertDatabaseCount('transactions', 0);

        $this->post(route('checkout.store'), $this->details)->assertSessionHasNoErrors();
        $this->post(route('checkout.store'), $this->details)->assertSessionHasErrors('checkout'); // refresh / double click
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_recording_the_same_order_twice_returns_the_same_transaction(): void
    {
        $t = $this->checkout();

        $again = app(\App\Services\TransactionService::class)->recordForOrder($t->order);

        $this->assertSame($t->id, $again->id);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_admin_dashboard_statistics_come_from_the_database(): void
    {
        Transaction::factory()->create(['status' => 'completed', 'total' => 300]);
        Transaction::factory()->create(['status' => 'completed', 'total' => 200]);
        Transaction::factory()->create(['status' => 'pending', 'total' => 999]);
        Transaction::factory()->create(['status' => 'cancelled', 'total' => 50]);
        Transaction::factory()->create(['status' => 'failed', 'total' => 10]);

        $this->actingAs($this->makeAdmin())->get(route('admin.transactions'))
            ->assertOk()
            ->assertViewHas('stats', ['total' => 5, 'revenue' => 500.0, 'completed' => 2, 'pending' => 1, 'cancelled' => 1])
            ->assertSee('500.00');
    }

    public function test_empty_state(): void
    {
        $this->actingAs($this->makeAdmin())->get(route('admin.transactions'))->assertOk()->assertSee('No transactions found.');
    }

    public function test_search_filters_sorting_and_pagination(): void
    {
        $ana = $this->makeCustomer();
        $ana->forceFill(['name' => 'Ana Reyes'])->save();
        $ben = $this->makeCustomer();
        $ben->forceFill(['name' => 'Ben Santos'])->save();

        $a = Transaction::factory()->create(['order_id' => Order::factory()->create(['user_id' => $ana->id])->id, 'payment_method' => 'gcash', 'status' => 'completed', 'total' => 900, 'created_at' => '2026-11-01 10:00:00']);
        $b = Transaction::factory()->create(['order_id' => Order::factory()->create(['user_id' => $ben->id])->id, 'payment_method' => 'cod', 'status' => 'pending', 'total' => 100, 'created_at' => '2026-11-20 10:00:00']);
        $admin = $this->actingAs($this->makeAdmin());

        $admin->get(route('admin.transactions', ['q' => 'Ana']))->assertSee($a->transaction_number)->assertDontSee($b->transaction_number);
        $admin->get(route('admin.transactions', ['q' => $b->transaction_number]))->assertSee($b->transaction_number)->assertDontSee($a->transaction_number);
        $admin->get(route('admin.transactions', ['status' => 'pending']))->assertSee($b->transaction_number)->assertDontSee($a->transaction_number);
        $admin->get(route('admin.transactions', ['payment_method' => 'gcash']))->assertSee($a->transaction_number)->assertDontSee($b->transaction_number);
        $admin->get(route('admin.transactions', ['from' => '2026-11-10', 'to' => '2026-11-30']))->assertSee($b->transaction_number)->assertDontSee($a->transaction_number);
        $admin->get(route('admin.transactions', ['sort' => 'amount', 'dir' => 'desc']))->assertSeeInOrder([$a->transaction_number, $b->transaction_number]);
        $admin->get(route('admin.transactions', ['sort' => 'amount', 'dir' => 'asc']))->assertSeeInOrder([$b->transaction_number, $a->transaction_number]);
        $admin->get(route('admin.transactions', ['status' => 'bogus', 'sort' => 'password']))->assertSessionHasErrors(['status', 'sort']);

        Transaction::factory()->count(12)->create();
        $admin->get(route('admin.transactions'))->assertViewHas('transactions', fn ($p) => $p->count() === 10 && $p->total() === 14);
        $admin->get(route('admin.transactions', ['page' => 2]))->assertViewHas('transactions', fn ($p) => $p->count() === 4);
    }

    public function test_details_page_shows_receipt_information(): void
    {
        $t = $this->checkout(['payment_method' => 'gcash']);

        $this->actingAs($this->makeAdmin())->get(route('admin.transactions.show', $t))
            ->assertOk()
            ->assertSee($t->transaction_number)->assertSee('Green Apple')->assertSee($t->customer->name)
            ->assertSee('Surigao City')->assertSee('GCash')->assertSee('350.00');
    }

    public function test_marking_cod_completed_and_gcash_needs_a_reference(): void
    {
        $cod = $this->checkout();
        $gcash = $this->checkout(['payment_method' => 'gcash']);
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->patch(route('admin.transactions.status', $cod), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $cod->fresh()->status);
        $this->assertNotNull($cod->fresh()->paid_at);
        $this->assertSame($admin->id, $cod->fresh()->status_changed_by);

        $this->actingAs($admin)->patch(route('admin.transactions.status', $gcash), ['status' => 'completed'])->assertSessionHasErrors('payment_reference');
        $this->assertSame('pending', $gcash->fresh()->status);
        $this->actingAs($admin)->patch(route('admin.transactions.status', $gcash), ['status' => 'completed', 'payment_reference' => 'GC-12345'])->assertSessionHasNoErrors();
        $this->assertSame('GC-12345', $gcash->fresh()->payment_reference);
    }

    public function test_invalid_status_changes_are_rejected(): void
    {
        $t = $this->checkout();
        $admin = $this->actingAs($this->makeAdmin());

        $admin->patch(route('admin.transactions.status', $t), ['status' => 'refunded'])->assertSessionHasErrors('status');
        $admin->patch(route('admin.transactions.status', $t), ['status' => ''])->assertSessionHasErrors('status');
        $admin->patch(route('admin.transactions.status', $t), ['status' => 'completed'])->assertSessionHasNoErrors();
        $admin->patch(route('admin.transactions.status', $t), ['status' => 'failed'])->assertSessionHasErrors('status');
        $admin->patch(route('admin.transactions.status', $t), ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertSame('completed', $t->fresh()->status);
        $this->assertSame('pending', $t->order->fresh()->status);
    }

    public function test_cancelling_a_transaction_cancels_the_order_and_restocks_once(): void
    {
        $t = $this->checkout();
        $listing = Listing::firstOrFail();
        $this->assertSame(8, $listing->quantity);

        $this->actingAs($this->makeAdmin())->patch(route('admin.transactions.status', $t), ['status' => 'cancelled'])->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $t->fresh()->status);
        $this->assertSame('cancelled', $t->order->fresh()->status);
        $this->assertSame(10, $listing->fresh()->quantity);
        $this->assertDatabaseCount('transactions', 1); // history kept, nothing deleted
    }

    public function test_failed_payment_blocks_fulfilment_but_can_still_be_cancelled(): void
    {
        $t = $this->checkout();
        $admin = $this->actingAs($this->makeAdmin());

        $admin->patch(route('admin.transactions.status', $t), ['status' => 'failed'])->assertSessionHasNoErrors();
        $admin->patch(route('admin.orders.status', $t->order), ['status' => 'confirmed'])->assertSessionHasErrors('status');
        $this->assertSame('pending', $t->order->fresh()->status);

        $admin->patch(route('admin.transactions.status', $t), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $t->order->fresh()->status);
    }

    public function test_delivering_completes_and_cancelling_the_order_cancels_the_transaction(): void
    {
        $delivered = $this->checkout();
        $cancelled = $this->checkout();
        $admin = $this->actingAs($this->makeAdmin());

        foreach (['confirmed', 'shipped', 'delivered'] as $s) {
            $admin->patch(route('admin.orders.status', $delivered->order), ['status' => $s]);
        }
        $this->assertSame('completed', $delivered->fresh()->status);

        $admin->patch(route('admin.orders.status', $cancelled->order), ['status' => 'cancelled']);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }

    public function test_customer_cancelling_their_order_cancels_the_transaction(): void
    {
        $t = $this->checkout();

        $this->actingAs($t->customer)->patch(route('orders.cancel', $t->order))->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $t->fresh()->status);
    }

    public function test_paid_orders_cannot_be_cancelled(): void
    {
        $t = $this->checkout();
        $admin = $this->actingAs($this->makeAdmin());
        $admin->patch(route('admin.transactions.status', $t), ['status' => 'completed']);

        $admin->patch(route('admin.orders.status', $t->order), ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->actingAs($t->customer)->patch(route('orders.cancel', $t->order))->assertSessionHasErrors('cancel');
        $this->assertSame('pending', $t->order->fresh()->status);
        $this->assertSame('completed', $t->fresh()->status);
    }

    public function test_customers_and_guests_cannot_reach_admin_transactions(): void
    {
        $t = Transaction::factory()->create();

        $this->get(route('admin.transactions'))->assertRedirect(route('admin.login'));
        $customer = $this->actingAs($this->makeCustomer());
        $customer->get(route('admin.transactions'))->assertForbidden();
        $customer->get(route('admin.transactions.show', $t))->assertForbidden();
        $customer->patch(route('admin.transactions.status', $t), ['status' => 'completed'])->assertForbidden();
        $this->assertSame('pending', $t->fresh()->status);
    }
}
