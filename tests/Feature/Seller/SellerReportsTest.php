<?php

namespace Tests\Feature\Seller;

use App\Models\Listing;
use App\Models\ListingEvent;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use App\Models\User;
use App\Services\SellerReports;
use App\Support\ReportPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class SellerReportsTest extends TestCase
{
    use RefreshDatabase;

    private function listingFor(User $seller, array $attrs = []): Listing
    {
        $listing = Listing::factory()->create($attrs + ['price' => '100.00', 'quantity' => 20, 'status' => 'active']);
        $listing->forceFill(['seller_id' => $seller->id])->save();

        return $listing;
    }

    /** An order of $qty x $listing at $price, with a payment in $payment status. */
    private function order(Listing $listing, int $qty, string $status = 'pending', string $payment = 'pending', ?User $buyer = null, string $price = '100.00', ?string $at = null): Order
    {
        $order = Order::create(['user_id' => ($buyer ?? $this->makeCustomer())->id, 'status' => $status, 'total' => $qty * (float) $price + 150]);
        OrderItem::create(['order_id' => $order->id, 'listing_id' => $listing->id, 'name' => $listing->name, 'unit_price' => $price, 'quantity' => $qty]);
        Transaction::factory()->create(['order_id' => $order->id, 'status' => $payment])
            ->forceFill(['paid_at' => $payment === 'completed' ? now() : null])->save();

        if ($at) {
            $order->forceFill(['created_at' => $at])->save();
        }

        return $order;
    }

    private function reports(User $seller, array $query = [], ?int $listingId = null): SellerReports
    {
        return new SellerReports($seller, ReportPeriod::fromRequest(Request::create('/', 'GET', $query)), $listingId);
    }

    public function test_reports_page_requires_sign_in_and_is_linked_from_the_seller_nav(): void
    {
        $this->get(route('seller.reports'))->assertRedirect(route('login'));

        $this->actingAs($this->makeCustomer())->get(route('seller.listings'))
            ->assertOk()
            ->assertSee(route('seller.reports'), false);
    }

    public function test_reports_page_renders_for_a_seller_with_no_data(): void
    {
        $this->actingAs($this->makeCustomer())->get(route('seller.reports'))
            ->assertOk()
            ->assertSee('All Reports')
            ->assertSee('Performance overview')
            ->assertSee('You have no listings yet')
            ->assertSee('does not collect buyer reviews');
    }

    public function test_revenue_counts_only_paid_orders_and_only_the_sellers_own_items(): void
    {
        $seller = $this->makeCustomer();
        $mine = $this->listingFor($seller);
        $other = $this->listingFor($this->makeCustomer());

        $this->order($mine, 2, 'delivered', 'completed');   // paid: 200
        $this->order($mine, 3, 'confirmed', 'completed');   // paid: 300
        $this->order($mine, 5, 'pending', 'pending');       // not paid
        $this->order($mine, 1, 'cancelled', 'cancelled');   // not paid
        $this->order($other, 9, 'delivered', 'completed');  // another seller

        $totals = $this->reports($seller)->totals(now()->subDay(), now()->addDay());

        $this->assertSame(4, $totals['orders']);
        $this->assertSame(1, $totals['pending']);
        $this->assertSame(1, $totals['processing']);
        $this->assertSame(1, $totals['completed']);
        $this->assertSame(1, $totals['cancelled']);
        $this->assertSame(2, $totals['paid_orders']);
        $this->assertSame(500.0, $totals['revenue']);
        $this->assertSame(5, $totals['units']);
        $this->assertSame(250.0, $totals['aov']);
        $this->assertSame(1000.0, $totals['gross']); // everything except the cancelled order
    }

    public function test_a_mixed_order_only_counts_the_sellers_own_lines(): void
    {
        $seller = $this->makeCustomer();
        $mine = $this->listingFor($seller, ['name' => 'My Mango']);
        $theirs = $this->listingFor($this->makeCustomer(), ['name' => 'Their Durian']);

        $order = $this->order($mine, 2, 'delivered', 'completed');
        OrderItem::create(['order_id' => $order->id, 'listing_id' => $theirs->id, 'name' => 'Their Durian', 'unit_price' => '999.00', 'quantity' => 1]);

        $this->assertSame(200.0, $this->reports($seller)->totals(now()->subDay(), now()->addDay())['revenue']);

        $this->actingAs($seller)->get(route('seller.reports'))
            ->assertOk()
            ->assertSee('My Mango')
            ->assertDontSee('Their Durian');
    }

    public function test_sellers_never_see_other_sellers_orders(): void
    {
        $seller = $this->makeCustomer();
        $this->listingFor($seller, ['name' => 'Fresh Pechay']);
        $other = $this->listingFor($this->makeCustomer(), ['name' => 'Secret Squash']);
        $buyer = User::factory()->create(['name' => 'Hidden Buyer']);
        $this->order($other, 1, 'delivered', 'completed', $buyer);

        $this->actingAs($seller)->get(route('seller.reports'))
            ->assertOk()
            ->assertSee('Fresh Pechay')
            ->assertDontSee('Secret Squash')
            ->assertDontSee('Hidden Buyer');
    }

    public function test_listing_report_is_owner_only(): void
    {
        $seller = $this->makeCustomer();
        $listing = $this->listingFor($seller, ['name' => 'Ube Halaya']);

        $this->actingAs($seller)->get(route('seller.reports.listing', $listing))->assertOk()->assertSee('Ube Halaya');
        $this->actingAs($this->makeCustomer())->get(route('seller.reports.listing', $listing))->assertForbidden();
    }

    public function test_product_page_views_are_recorded_once_per_visitor_and_not_for_the_seller(): void
    {
        $seller = $this->makeCustomer();
        $listing = $this->listingFor($seller);
        $buyer = $this->makeCustomer();

        $this->actingAs($buyer)->get(route('products.show', $listing))->assertOk();
        $this->actingAs($buyer)->get(route('products.show', $listing))->assertOk(); // repeat within the window
        $this->actingAs($seller)->get(route('products.show', $listing))->assertOk(); // own listing

        $this->assertSame(1, ListingEvent::where('type', ListingEvent::TYPE_VIEW)->count());

        $this->travel(ListingEvent::VIEW_WINDOW_MINUTES + 1)->minutes();
        $this->actingAs($buyer)->get(route('products.show', $listing))->assertOk();

        $this->assertSame(2, ListingEvent::where('type', ListingEvent::TYPE_VIEW)->count());
    }

    public function test_wishlist_additions_are_recorded_but_quantity_changes_are_not(): void
    {
        $listing = $this->listingFor($this->makeCustomer());
        $buyer = $this->makeCustomer();

        $this->actingAs($buyer)->post(route('wishlist.store', $listing), ['quantity' => 1]);
        $this->actingAs($buyer)->post(route('wishlist.store', $listing), ['quantity' => 1]);

        $this->assertSame(1, ListingEvent::where('type', ListingEvent::TYPE_WISHLIST)->count());
    }

    public function test_engagement_and_conversion_use_tracked_events(): void
    {
        $seller = $this->makeCustomer();
        $listing = $this->listingFor($seller);
        $buyer = $this->makeCustomer();

        foreach (range(1, 4) as $i) {
            ListingEvent::create(['listing_id' => $listing->id, 'type' => ListingEvent::TYPE_VIEW, 'visitor' => "v$i"]);
        }
        ListingEvent::create(['listing_id' => $listing->id, 'type' => ListingEvent::TYPE_WISHLIST, 'user_id' => $buyer->id]);
        Message::create(['sender_id' => $buyer->id, 'recipient_id' => $seller->id, 'listing_id' => $listing->id, 'body' => 'Is this fresh?']);
        Message::create(['sender_id' => $buyer->id, 'recipient_id' => $seller->id, 'listing_id' => $listing->id, 'body' => 'And available?']);
        $this->order($listing, 1, 'delivered', 'completed', $buyer);

        $engagement = $this->reports($seller)->engagement();

        $this->assertSame(4, $engagement['views']);
        $this->assertSame(1, $engagement['wishlist']);
        $this->assertSame(1, $engagement['inquiries']);
        $this->assertSame(2, $engagement['messages']);
        $this->assertSame(1, $engagement['purchases']);
        $this->assertSame(25.0, $engagement['conversion']['rate']);
    }

    public function test_no_conversion_rate_without_view_tracking(): void
    {
        $seller = $this->makeCustomer();
        $this->order($this->listingFor($seller), 1, 'delivered', 'completed');

        $this->assertNull($this->reports($seller)->engagement()['conversion']);
    }

    public function test_previous_period_change_is_only_given_when_there_is_earlier_data(): void
    {
        $seller = $this->makeCustomer();
        $listing = $this->listingFor($seller);

        $this->order($listing, 2, 'delivered', 'completed');
        $this->assertNull($this->reports($seller, ['range' => '7d'])->overview()['changes']['revenue']);

        $this->order($listing, 1, 'delivered', 'completed', at: now()->subDays(10)->toDateTimeString());
        $this->assertSame(100.0, $this->reports($seller, ['range' => '7d'])->overview()['changes']['revenue']); // 200 vs 100
    }

    public function test_period_filter_limits_orders_and_charts_bucket_them(): void
    {
        $seller = $this->makeCustomer();
        $listing = $this->listingFor($seller);
        $this->order($listing, 1, 'delivered', 'completed', at: now()->subDays(2)->toDateTimeString());
        $this->order($listing, 1, 'delivered', 'completed', at: now()->subDays(60)->toDateTimeString());

        $this->assertSame(1, $this->reports($seller, ['range' => '7d'])->overview()['totals']['orders']);
        $this->assertSame(2, $this->reports($seller, ['range' => '90d'])->overview()['totals']['orders']);

        $chart = $this->reports($seller, ['range' => '7d', 'group' => 'day'])->salesChart();
        $this->assertCount(7, $chart['labels']);
        $this->assertSame(100.0, array_sum($chart['series']['revenue']['values']));

        $monthly = $this->reports($seller, ['range' => '12m', 'group' => 'month'])->salesChart();
        $this->assertCount(12, $monthly['labels']);
        $this->assertSame(2, array_sum($monthly['series']['orders']['values']));
    }

    public function test_invalid_and_custom_periods(): void
    {
        $bad = ReportPeriod::fromRequest(Request::create('/', 'GET', ['range' => 'nope', 'group' => 'hourly']));
        $this->assertSame('30d', $bad->preset);
        $this->assertSame(30, $bad->days());

        $swapped = ReportPeriod::fromRequest(Request::create('/', 'GET', ['range' => 'custom', 'from' => '2026-03-10', 'to' => '2026-03-01']));
        $this->assertSame('2026-03-01', $swapped->from->format('Y-m-d'));
        $this->assertSame(10, $swapped->days());

        $invalid = ReportPeriod::fromRequest(Request::create('/', 'GET', ['range' => 'custom', 'from' => '2026-02-31', 'to' => '2026-03-01']));
        $this->assertSame('30d', $invalid->preset);
    }

    public function test_listing_table_search_status_and_sort(): void
    {
        $seller = $this->makeCustomer();
        $best = $this->listingFor($seller, ['name' => 'Carabao Mango']);
        $this->listingFor($seller, ['name' => 'Saba Banana']);
        $this->listingFor($seller, ['name' => 'Old Tomato', 'status' => 'inactive']);
        $this->order($best, 4, 'delivered', 'completed');

        $reports = $this->reports($seller);
        $rows = $reports->listingTable(['sort' => 'revenue']);
        $this->assertSame('Carabao Mango', $rows->first()->name);
        $this->assertSame('Top performer', $rows->first()->flags[0][0]);

        $this->assertSame(['Saba Banana'], $reports->listingTable(['q' => 'banana'])->pluck('name')->all());
        $this->assertSame(['Old Tomato'], $reports->listingTable(['status' => 'inactive'])->pluck('name')->all());
    }

    public function test_order_filters_and_csv_export(): void
    {
        $seller = $this->makeCustomer();
        $listing = $this->listingFor($seller, ['name' => '=HYPERLINK("x")']);
        $this->order($listing, 1, 'pending', 'pending');
        $this->order($listing, 2, 'delivered', 'completed');

        $this->assertSame(1, $this->reports($seller)->orderQuery(['payment' => 'completed'])->get()->count());
        $this->assertSame(1, $this->reports($seller)->orderQuery(['status' => 'pending'])->get()->count());

        $csv = $this->actingAs($seller)->get(route('seller.reports.export', ['report' => 'orders']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Order ID', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv); // formula neutralised

        $this->actingAs($seller)->get(route('seller.reports.export', ['report' => 'listings']))->assertOk();
        $this->actingAs($seller)->get('/seller/reports/export/users')->assertNotFound();
    }
}
