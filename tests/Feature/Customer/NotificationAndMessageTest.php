<?php

namespace Tests\Feature\Customer;

use App\Models\Listing;
use App\Models\Message;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WishlistItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationAndMessageTest extends TestCase
{
    use RefreshDatabase;

    private function listingFor(User $seller, array $attributes = []): Listing
    {
        $listing = Listing::factory()->create($attributes + ['quantity' => 10, 'price' => 100]);
        $listing->forceFill(['seller_id' => $seller->id])->save();

        return $listing;
    }

    private function order(User $buyer, Listing $listing): Order
    {
        WishlistItem::create(['user_id' => $buyer->id, 'listing_id' => $listing->id, 'quantity' => 2]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'full_name' => 'Juan Cruz', 'address' => 'Surigao City', 'phone' => '09123456789', 'payment_method' => 'cod',
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    public function test_checkout_and_status_changes_notify_buyer_and_seller(): void
    {
        [$buyer, $seller, $admin] = [$this->makeCustomer(), $this->makeCustomer(), $this->makeAdmin()];
        $order = $this->order($buyer, $this->listingFor($seller, ['name' => 'Rice Sack']));

        $this->assertSame(1, $buyer->notifications()->count());
        $this->assertStringContainsString('2 × Rice Sack', $seller->notifications()->first()->data['body']);

        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'confirmed']);
        $this->assertSame(2, $buyer->notifications()->count());
        $this->assertSame(2, $seller->notifications()->count());

        $this->actingAs($admin)->patch(route('admin.transactions.status', Transaction::firstOrFail()), ['status' => 'completed'])
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $buyer->notifications()->count());

        // A refused change tells nobody anything.
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'delivered']);
        $this->assertSame(3, $buyer->notifications()->count());
    }

    public function test_buyer_is_not_notified_about_their_own_cancellation(): void
    {
        [$buyer, $seller] = [$this->makeCustomer(), $this->makeCustomer()];
        $order = $this->order($buyer, $this->listingFor($seller));

        $this->patch(route('orders.cancel', $order));

        $this->assertSame(1, $buyer->notifications()->count());
        $this->assertSame(2, $seller->notifications()->count());
    }

    public function test_notifications_can_be_read_and_removed_only_by_their_owner(): void
    {
        [$buyer, $seller] = [$this->makeCustomer(), $this->makeCustomer()];
        $order = $this->order($buyer, $this->listingFor($seller));
        $notification = $buyer->notifications()->firstOrFail();

        $this->actingAs($seller)->post(route('notifications.open', $notification->id))->assertNotFound();
        $this->delete(route('notifications.destroy', $notification->id))->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);

        $this->actingAs($buyer)->get(route('notifications'))->assertOk()->assertSee("Order #{$order->id} placed")->assertSee('1 unread');
        $this->post(route('notifications.open', $notification->id))->assertRedirect(route('orders.show', $order, false));
        $this->assertNotNull($notification->fresh()->read_at);
        $this->get(route('notifications', ['filter' => 'unread']))->assertSee('No unread notifications');

        $this->delete(route('notifications.destroy', $notification->id));
        $this->assertSame(0, $buyer->notifications()->count());

        $this->actingAs($seller)->patch(route('notifications.read-all'));
        $this->assertSame(0, $seller->unreadNotifications()->count());
    }

    public function test_buyer_and_seller_can_chat_and_unread_counts_clear(): void
    {
        [$buyer, $seller] = [$this->makeCustomer(), $this->makeCustomer()];
        $listing = $this->listingFor($seller, ['name' => 'Rice Sack']);

        $this->actingAs($buyer)->get(route('products.show', $listing))->assertSee('Message seller');
        $this->get(route('messages.show', ['user' => $seller, 'listing' => $listing->id]))->assertOk()->assertSee('Rice Sack');
        $this->post(route('messages.store', $seller), ['body' => 'Is this available?', 'listing_id' => $listing->id])
            ->assertRedirect(route('messages.show', $seller));

        $this->assertSame(1, $seller->unreadMessagesCount());
        $this->actingAs($seller)->get(route('messages'))->assertOk()->assertSee('Is this available?')->assertSee($buyer->name);
        $this->get(route('messages.show', $buyer))->assertOk()->assertSee('About: Rice Sack');
        $this->assertSame(0, $seller->unreadMessagesCount());

        $this->post(route('messages.store', $buyer), ['body' => 'Yes it is']);
        $this->actingAs($buyer)->getJson(route('messages.updates', $seller).'?after=1')
            ->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.body', 'Yes it is');
        $this->assertSame(0, $buyer->unreadMessagesCount());
    }

    public function test_strangers_cannot_be_messaged_and_conversations_stay_private(): void
    {
        [$a, $b, $outsider] = [$this->makeCustomer(), $this->makeCustomer(), $this->makeCustomer()];

        $this->actingAs($a)->get(route('messages.show', $b))->assertForbidden();
        $this->post(route('messages.store', $b), ['body' => 'hi'])->assertForbidden();
        $this->post(route('messages.store', $a), ['body' => 'hi'])->assertForbidden();
        $this->assertDatabaseCount('messages', 0);

        Message::create(['sender_id' => $a->id, 'recipient_id' => $b->id, 'body' => 'private words']);
        $this->actingAs($outsider)->get(route('messages'))->assertDontSee('private words');
        $this->get(route('messages.show', $a))->assertForbidden();
        $this->getJson(route('messages.updates', $a))->assertForbidden();

        $this->actingAs($b)->post(route('messages.store', $a), ['body' => ''])->assertSessionHasErrors('body');
        $this->post(route('messages.store', $a), ['body' => str_repeat('x', 2001)])->assertSessionHasErrors('body');
    }
}
