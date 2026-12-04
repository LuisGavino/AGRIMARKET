<?php

namespace Tests\Feature\Customer;

use App\Models\Listing;
use App\Models\Order;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private array $details = ['full_name' => 'Juan Cruz', 'address' => 'Surigao City', 'phone' => '09123456789', 'payment_method' => 'cod'];

    public function test_wishlist_create_read_update_delete(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['name' => 'Wish Apple', 'quantity' => 3]);
        $this->actingAs($me);

        $this->get(route('wishlist'))->assertOk()->assertSee('Your Wishlist / Cart is empty');
        $this->post(route('wishlist.store', $listing))->assertRedirect();
        $this->post(route('wishlist.store', $listing))->assertRedirect();
        $item = WishlistItem::firstOrFail();
        $this->assertSame(2, $item->quantity);
        $this->assertDatabaseCount('wishlist_items', 1);

        $this->get(route('wishlist'))->assertSee('Wish Apple');
        $this->patch(route('wishlist.update', $item), ['quantity' => 3])->assertSessionHasNoErrors();
        $this->assertSame(3, $item->fresh()->quantity);
        $this->patch(route('wishlist.update', $item), ['quantity' => 4])->assertSessionHasErrors('quantity');
        $this->patch(route('wishlist.update', $item), ['quantity' => 0])->assertSessionHasErrors('quantity');

        $this->delete(route('wishlist.destroy', $item))->assertRedirect();
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_unavailable_and_own_listings_cannot_be_added(): void
    {
        $me = $this->makeCustomer();
        $own = Listing::factory()->create();
        $own->forceFill(['seller_id' => $me->id])->save();
        $this->actingAs($me);

        $this->post(route('wishlist.store', $own))->assertSessionHasErrors('wishlist');
        $this->post(route('wishlist.store', Listing::factory()->create(['quantity' => 0])))->assertSessionHasErrors('wishlist');
        $this->post(route('wishlist.store', Listing::factory()->create(['status' => 'inactive'])))->assertNotFound();
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_another_customers_wishlist_cannot_be_touched(): void
    {
        $item = WishlistItem::create(['user_id' => $this->makeCustomer()->id, 'listing_id' => Listing::factory()->create()->id]);
        $this->actingAs($this->makeCustomer());

        $this->patch(route('wishlist.update', $item), ['quantity' => 2])->assertForbidden();
        $this->delete(route('wishlist.destroy', $item))->assertForbidden();
        $this->assertModelExists($item);
    }

    public function test_checkout_creates_order_takes_stock_and_empties_wishlist(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['price' => '99.50', 'quantity' => 5]);
        $me->wishlistItems()->create(['listing_id' => $listing->id, 'quantity' => 2]);
        $this->actingAs($me);

        $this->get(route('checkout'))->assertOk()->assertSee('349.00');
        $this->post(route('checkout.store'), $this->details + ['expected_total' => '349.00', 'total' => '1', 'user_id' => 999])
            ->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame($me->id, $order->user_id);
        $this->assertEquals(349, $order->total);
        $this->assertSame('pending', $order->status);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'listing_id' => $listing->id, 'quantity' => 2]);
        $this->assertSame(3, $listing->fresh()->quantity);
        $this->assertDatabaseCount('wishlist_items', 0);
        $this->assertDatabaseHas('stock_movements', ['listing_id' => $listing->id, 'change' => -2, 'quantity_after' => 3, 'order_id' => $order->id]);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Surigao City')->assertSee('Cancel order');
    }

    public function test_checkout_rejects_bad_input_short_stock_and_changed_prices(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['quantity' => 5]);
        $other = Listing::factory()->create(['quantity' => 1]);
        $me->wishlistItems()->create(['listing_id' => $listing->id, 'quantity' => 1]);
        $short = $me->wishlistItems()->create(['listing_id' => $other->id, 'quantity' => 2]);
        $this->actingAs($me);

        $this->post(route('checkout.store'), [])->assertSessionHasErrors(['full_name', 'address', 'phone', 'payment_method']);
        $this->post(route('checkout.store'), $this->details)->assertSessionHasErrors('checkout');
        $short->update(['quantity' => 1]);
        $this->post(route('checkout.store'), $this->details + ['expected_total' => '1.00'])->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $listing->fresh()->quantity);
        $this->assertDatabaseCount('wishlist_items', 2);
    }

    public function test_cancelling_restores_stock_once_and_only_while_pending(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['quantity' => 5]);
        $me->wishlistItems()->create(['listing_id' => $listing->id, 'quantity' => 2]);
        $this->actingAs($me)->post(route('checkout.store'), $this->details);
        $order = Order::firstOrFail();

        $this->actingAs($this->makeCustomer())->patch(route('orders.cancel', $order))->assertForbidden();

        $this->actingAs($me)->patch(route('orders.cancel', $order))->assertSessionHasNoErrors();
        $this->actingAs($me)->patch(route('orders.cancel', $order))->assertSessionHasErrors('cancel');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $listing->fresh()->quantity);

        $confirmed = Order::factory()->create(['user_id' => $me->id, 'status' => 'confirmed']);
        $this->actingAs($me)->patch(route('orders.cancel', $confirmed))->assertSessionHasErrors('cancel');
    }

    public function test_admin_cancel_restocks_only_orders_that_took_stock(): void
    {
        $listing = Listing::factory()->create(['quantity' => 5]);
        $manual = Order::factory()->create();
        $manual->items()->create(['listing_id' => $listing->id, 'name' => 'x', 'unit_price' => 1, 'quantity' => 2]);

        $this->actingAs($this->makeAdmin())->patch(route('admin.orders.status', $manual), ['status' => 'cancelled']);

        $this->assertSame(5, $listing->fresh()->quantity);
    }

    public function test_guests_cannot_use_wishlist_or_checkout(): void
    {
        $listing = Listing::factory()->create();

        $this->post(route('wishlist.store', $listing))->assertRedirect(route('login'));
        $this->post(route('checkout.store'), $this->details)->assertRedirect(route('login'));
        $this->assertDatabaseCount('orders', 0);
    }
}
