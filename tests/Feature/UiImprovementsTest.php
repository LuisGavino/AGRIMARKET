<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Models\WishlistItem;
use App\Support\Format;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Covers the UI/UX polish: formatting, navigation, headings, quantity, checkout guard, password reset. */
class UiImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private array $details = ['full_name' => 'Juan Cruz', 'address' => 'Surigao City', 'phone' => '09123456789', 'payment_method' => 'cod'];

    public function test_money_and_date_formats(): void
    {
        $this->assertSame('₱1,200.00', Format::money(1200));
        $this->assertSame('₱1,234,567.50', Format::money('1234567.5'));
        $this->assertSame('₱0.00', Format::money(null));
        $this->assertSame('3 Dec 2026', Format::date(Carbon::parse('2026-12-03 13:21')));
        $this->assertSame('3 Dec 2026, 1:21 PM', Format::date('2026-12-03 13:21', true));
        $this->assertSame('—', Format::date(null));
    }

    public function test_customer_sidebar_links_to_orders_and_transactions_but_not_admin(): void
    {
        $this->actingAs($this->makeCustomer())->get(route('home'))->assertOk()
            ->assertSee(route('orders.index'))
            ->assertSee(route('transactions.index'))
            ->assertSee('My Orders')
            ->assertSee('My Transactions')
            ->assertSee('Wishlist / Cart')
            ->assertDontSee(route('admin.dashboard'));
    }

    public function test_notifications_and_messages_show_coming_soon_without_fake_content(): void
    {
        $this->actingAs($this->makeCustomer());
        $this->get(route('notifications'))->assertOk()->assertSee('Notifications are coming soon');
        $this->get(route('messages'))->assertOk()->assertSee('Messaging is coming soon');
    }

    public function test_products_heading_matches_context_and_prices_use_peso_format(): void
    {
        Listing::factory()->create(['name' => 'Fresh Carrots', 'price' => 1200]);

        $this->get(route('products'))->assertOk()->assertSee('All Products')->assertSee('₱1,200.00')->assertDontSee('Featured Products');
        $this->get(route('products', ['q' => 'carrot']))->assertOk()->assertSee('Search Results');
        $this->get(route('products', ['q' => 'nothing-matches-this']))->assertOk()->assertSee('No products found');
    }

    public function test_product_page_shows_stock_badge_and_quantity_selector(): void
    {
        $low = Listing::factory()->create(['quantity' => 3, 'price' => 50]);
        $this->get(route('products.show', $low))->assertOk()->assertSee('Only 3 left')->assertSee('max="3"', false)->assertSee('₱50.00');

        $plenty = Listing::factory()->create(['quantity' => 40]);
        $this->get(route('products.show', $plenty))->assertOk()->assertSee('In stock');

        $none = Listing::factory()->create(['quantity' => 0]);
        $this->get(route('products.show', $none))->assertOk()->assertSee('Out of stock');
    }

    public function test_selected_quantity_is_validated_against_stock(): void
    {
        $listing = Listing::factory()->create(['quantity' => 5]);
        $this->actingAs($this->makeCustomer());

        $this->post(route('wishlist.store', $listing), ['quantity' => 6])->assertSessionHasErrors('quantity');
        $this->post(route('wishlist.store', $listing), ['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('wishlist_items', 0);

        $this->post(route('wishlist.store', $listing), ['quantity' => 4])->assertSessionHasNoErrors();
        $this->assertSame(4, WishlistItem::firstOrFail()->quantity);

        // Adding more than what is left caps at the available stock.
        $this->post(route('wishlist.store', $listing), ['quantity' => 3])->assertSessionHasNoErrors();
        $this->assertSame(5, WishlistItem::firstOrFail()->quantity);
    }

    public function test_repeated_checkout_with_same_token_creates_one_order(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['quantity' => 5, 'price' => 100]);
        WishlistItem::create(['user_id' => $me->id, 'listing_id' => $listing->id, 'quantity' => 1]);
        $this->actingAs($me);

        $this->get(route('checkout'))->assertOk()->assertSee('data-loading', false)->assertSee('btn--primary', false);

        $token = (string) Str::uuid();
        $first = $this->post(route('checkout.store'), $this->details + ['checkout_token' => $token]);
        $order = Order::firstOrFail();
        $first->assertRedirect(route('orders.show', $order));

        $this->post(route('checkout.store'), $this->details + ['checkout_token' => $token])
            ->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_my_orders_page_shows_order_cards_with_status_badges(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['name' => 'Rice Sack', 'quantity' => 5, 'price' => 1200]);
        WishlistItem::create(['user_id' => $me->id, 'listing_id' => $listing->id, 'quantity' => 2]);
        $this->actingAs($me)->post(route('checkout.store'), $this->details);

        $this->get(route('orders.index'))->assertOk()
            ->assertSee('Rice Sack')
            ->assertSee('status-badge--warning', false)
            ->assertSee(Format::date(now()));
    }

    public function test_empty_orders_page_offers_shopping(): void
    {
        $this->actingAs($this->makeCustomer())->get(route('orders.index'))->assertOk()
            ->assertSee('You have no orders yet')->assertSee('Start Shopping');
    }

    public function test_landing_page_calls_to_action(): void
    {
        $this->get(route('landing'))->assertOk()->assertSee('Browse Products')->assertSee('Sign Up / Start Selling')->assertSee(route('signup'));

        $this->actingAs($this->makeCustomer())->get(route('landing'))->assertOk()
            ->assertSee('Browse Products')->assertDontSee('Sign Up / Start Selling')->assertSee(route('seller.choose-type'));
    }

    public function test_terms_page_and_auth_links_work(): void
    {
        $this->get(route('terms'))->assertOk()->assertSee('Terms &amp; Policy', false);
        $this->get(route('signup'))->assertOk()->assertSee(route('terms'));
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'))->assertSee('Not available yet');
    }

    public function test_forgot_password_sends_link_and_resets_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'farmer@example.com']);

        $this->get(route('password.request'))->assertOk();
        $this->post(route('password.email'), ['email' => 'farmer@example.com'])->assertSessionHas('status');
        // Unknown addresses get the same answer.
        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk();
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'New-Password-123', 'password_confirmation' => 'New-Password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('New-Password-123', $user->fresh()->password));
    }

    public function test_seller_listings_use_confirm_modal_and_disabled_unavailable_actions(): void
    {
        $me = $this->makeCustomer();
        $listing = Listing::factory()->create(['price' => 1200]);
        $listing->forceFill(['seller_id' => $me->id])->save();

        $this->actingAs($me)->get(route('seller.listings'))->assertOk()
            ->assertSee('data-confirm=', false)
            ->assertSee('data-share=', false)
            ->assertSee('Not available yet')
            ->assertSee('₱1,200.00')
            ->assertDontSee('onsubmit=', false);
    }
}
