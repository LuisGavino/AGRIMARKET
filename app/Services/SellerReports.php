<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingEvent;
use App\Models\Message;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Format;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every figure on the seller reports page, calculated from the database and limited to one
 * seller's listings (and optionally a single listing).
 *
 * Definitions, used the same way everywhere:
 *  - A seller's share of an order is the sum of unit price x quantity of the items from their
 *    own listings. The flat shipping fee belongs to the whole order and is never counted.
 *  - Revenue and units sold count only orders whose payment (transaction) is "completed".
 *  - Dates are order dates (orders.created_at); events use the time they happened.
 *  - Order status groups: pending; processing = confirmed or shipped; completed = delivered; cancelled.
 *  - Views and wishlist additions exist only since listing_events started recording them, so
 *    comparisons and conversion rates are only given for time that tracking covers.
 */
class SellerReports
{
    public const ORDER_STATUS_FILTERS = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const LISTING_SORTS = [
        'revenue' => 'Revenue',
        'units_sold' => 'Sales',
        'views_count' => 'Views',
        'orders_count' => 'Orders',
        'newest' => 'Newest',
    ];

    public const RANKINGS = ['revenue' => 'Revenue', 'units_sold' => 'Units sold', 'views_count' => 'Views'];

    /** @var array<string, CarbonImmutable>|null */
    private ?array $trackingSince = null;

    public function __construct(
        private User $seller,
        private ReportPeriod $period,
        private ?int $listingId = null,
    ) {}

    // ---------------------------------------------------------------------
    // Headline figures
    // ---------------------------------------------------------------------

    /** Totals for any date range. All values are plain numbers. */
    public function totals(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = $this->items($from, $to)->selectRaw("
            COUNT(DISTINCT o.id) AS orders,
            COUNT(DISTINCT CASE WHEN o.status = 'pending' THEN o.id END) AS pending,
            COUNT(DISTINCT CASE WHEN o.status IN ('confirmed', 'shipped') THEN o.id END) AS processing,
            COUNT(DISTINCT CASE WHEN o.status = 'delivered' THEN o.id END) AS completed,
            COUNT(DISTINCT CASE WHEN o.status = 'cancelled' THEN o.id END) AS cancelled,
            COUNT(DISTINCT CASE WHEN t.status = 'completed' THEN o.id END) AS paid_orders,
            COALESCE(SUM(CASE WHEN t.status = 'completed' THEN oi.unit_price * oi.quantity ELSE 0 END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN t.status = 'completed' THEN oi.quantity ELSE 0 END), 0) AS units,
            COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN oi.unit_price * oi.quantity ELSE 0 END), 0) AS gross
        ")->first();

        $totals = [];
        foreach (['orders', 'pending', 'processing', 'completed', 'cancelled', 'paid_orders', 'units'] as $key) {
            $totals[$key] = (int) ($row->$key ?? 0);
        }
        $totals['revenue'] = round((float) ($row->revenue ?? 0), 2);
        $totals['gross'] = round((float) ($row->gross ?? 0), 2);
        $totals['aov'] = $totals['paid_orders'] > 0 ? round($totals['revenue'] / $totals['paid_orders'], 2) : null;

        return $totals;
    }

    /** The six performance cards, each with an optional % change vs the previous period. */
    public function overview(): array
    {
        $now = $this->totals($this->period->from, $this->period->to);
        [$prevFrom, $prevTo] = $this->period->previous();
        $before = $this->totals($prevFrom, $prevTo);

        $views = $this->eventCount(ListingEvent::TYPE_VIEW, $this->period->from, $this->period->to);
        $viewsBefore = $this->tracks(ListingEvent::TYPE_VIEW, $prevFrom)
            ? $this->eventCount(ListingEvent::TYPE_VIEW, $prevFrom, $prevTo)
            : null;

        $active = $this->listings()->where('status', 'active')->count();

        return [
            'totals' => $now,
            'previous' => $before,
            'changes' => [
                'revenue' => $this->change($now['revenue'], $before['revenue']),
                'orders' => $this->change($now['orders'], $before['orders']),
                'units' => $this->change($now['units'], $before['units']),
                'views' => $viewsBefore === null ? null : $this->change($views, $viewsBefore),
            ],
            'views' => $views,
            'viewsTrackedSince' => $this->trackingSince()[ListingEvent::TYPE_VIEW] ?? null,
            'activeListings' => $active,
            'allListings' => $this->listings()->count(),
        ];
    }

    // ---------------------------------------------------------------------
    // Charts
    // ---------------------------------------------------------------------

    /** Revenue, units sold, orders and average order value per bucket of the period. */
    public function salesChart(): array
    {
        $buckets = $this->period->buckets();
        $zero = array_fill_keys(array_keys($buckets), 0);
        [$revenue, $units, $orders, $paid] = [$zero, $zero, $zero, $zero];

        $rows = $this->items($this->period->from, $this->period->to)
            ->selectRaw("DATE(o.created_at) AS day,
                COUNT(DISTINCT o.id) AS orders,
                COUNT(DISTINCT CASE WHEN t.status = 'completed' THEN o.id END) AS paid_orders,
                COALESCE(SUM(CASE WHEN t.status = 'completed' THEN oi.unit_price * oi.quantity ELSE 0 END), 0) AS revenue,
                COALESCE(SUM(CASE WHEN t.status = 'completed' THEN oi.quantity ELSE 0 END), 0) AS units")
            ->groupByRaw('DATE(o.created_at)')
            ->get();

        foreach ($rows as $row) {
            $key = $this->period->bucketOf((string) $row->day);
            if (isset($zero[$key])) {
                $revenue[$key] += (float) $row->revenue;
                $units[$key] += (int) $row->units;
                $orders[$key] += (int) $row->orders;
                $paid[$key] += (int) $row->paid_orders;
            }
        }

        $aov = [];
        foreach ($revenue as $key => $amount) {
            $aov[$key] = $paid[$key] > 0 ? round($amount / $paid[$key], 2) : null;
        }

        return [
            'labels' => array_values($buckets),
            'series' => [
                'revenue' => ['label' => 'Revenue', 'format' => 'money', 'values' => array_map(fn ($v) => round($v, 2), array_values($revenue))],
                'units' => ['label' => 'Units sold', 'format' => 'number', 'values' => array_values($units)],
                'orders' => ['label' => 'Orders', 'format' => 'number', 'values' => array_values($orders)],
                'aov' => ['label' => 'Avg. order value', 'format' => 'money', 'values' => array_values($aov)],
            ],
        ];
    }

    /** Engagement totals, trends and the purchase conversion rate. */
    public function engagement(): array
    {
        [$from, $to] = [$this->period->from, $this->period->to];
        $since = $this->trackingSince();
        $totals = $this->totals($from, $to);

        // Conversion only over the part of the period that view tracking covers.
        $conversion = null;
        if (isset($since[ListingEvent::TYPE_VIEW]) && $since[ListingEvent::TYPE_VIEW]->lessThanOrEqualTo($to)) {
            $windowFrom = $since[ListingEvent::TYPE_VIEW]->greaterThan($from) ? $since[ListingEvent::TYPE_VIEW] : $from;
            $views = $this->eventCount(ListingEvent::TYPE_VIEW, $windowFrom, $to);
            $purchases = $this->totals($windowFrom, $to)['paid_orders'];
            $conversion = [
                'rate' => $views > 0 ? round($purchases / $views * 100, 1) : null,
                'views' => $views,
                'purchases' => $purchases,
                'partial' => $windowFrom->greaterThan($from),
                'from' => $windowFrom,
            ];
        }

        $buckets = $this->period->buckets();
        $zero = array_fill_keys(array_keys($buckets), 0);
        $series = [ListingEvent::TYPE_VIEW => $zero, ListingEvent::TYPE_WISHLIST => $zero, 'purchases' => $zero];

        $this->events($from, $to)
            ->selectRaw('DATE(e.created_at) AS day, e.type, COUNT(*) AS total')
            ->groupByRaw('DATE(e.created_at), e.type')
            ->get()
            ->each(function ($row) use (&$series, $zero) {
                $key = $this->period->bucketOf((string) $row->day);
                if (isset($series[$row->type]) && isset($zero[$key])) {
                    $series[$row->type][$key] += (int) $row->total;
                }
            });

        $this->items($from, $to)
            ->where('t.status', 'completed')
            ->selectRaw('DATE(o.created_at) AS day, COUNT(DISTINCT o.id) AS total')
            ->groupByRaw('DATE(o.created_at)')
            ->get()
            ->each(function ($row) use (&$series, $zero) {
                $key = $this->period->bucketOf((string) $row->day);
                if (isset($zero[$key])) {
                    $series['purchases'][$key] += (int) $row->total;
                }
            });

        $messages = Message::query()
            ->where('recipient_id', $this->seller->id)
            ->whereBetween('created_at', [$from, $to])
            ->when($this->listingId, fn ($q) => $q->where('listing_id', $this->listingId));

        $inquiries = DB::table('messages as m')
            ->join('listings as l', 'l.id', '=', 'm.listing_id')
            ->where('l.seller_id', $this->seller->id)
            ->where('m.recipient_id', $this->seller->id)
            ->when($this->listingId, fn ($q) => $q->where('l.id', $this->listingId))
            ->whereBetween('m.created_at', [$from, $to])
            ->distinct()
            ->count('m.sender_id');

        return [
            'views' => array_sum($series[ListingEvent::TYPE_VIEW]),
            'wishlist' => array_sum($series[ListingEvent::TYPE_WISHLIST]),
            'inquiries' => $inquiries,
            'messages' => $messages->count(),
            'purchases' => $totals['paid_orders'],
            'conversion' => $conversion,
            'trackingSince' => $since,
            'chart' => [
                'labels' => array_values($buckets),
                'series' => [
                    'views' => ['label' => 'Views', 'format' => 'number', 'values' => array_values($series[ListingEvent::TYPE_VIEW])],
                    'wishlist' => ['label' => 'Wishlist / cart adds', 'format' => 'number', 'values' => array_values($series[ListingEvent::TYPE_WISHLIST])],
                    'purchases' => ['label' => 'Paid orders', 'format' => 'number', 'values' => array_values($series['purchases'])],
                ],
            ],
        ];
    }

    // ---------------------------------------------------------------------
    // Listings
    // ---------------------------------------------------------------------

    /**
     * Listing performance table for the period.
     *
     * @param  array{q?: string, status?: string, sort?: string}  $filters
     */
    public function listingTable(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        $paginator = $this->listingQuery($filters)->paginate($perPage, ['*'], 'lpage')->withQueryString();
        $top = $this->topListingIds();
        $covered = $this->tracks(ListingEvent::TYPE_VIEW, $this->period->from);

        $paginator->getCollection()->each(fn (Listing $l) => $l->setAttribute('flags', $this->flags($l, $top, $covered)));

        return $paginator;
    }

    /** Same rows as the table, unpaginated (for the CSV export). */
    public function listingQuery(array $filters): EloquentBuilder
    {
        $term = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
        $status = $filters['status'] ?? null;
        $sort = isset(self::LISTING_SORTS[$filters['sort'] ?? '']) ? $filters['sort'] : 'revenue';

        $query = $this->withMetrics($this->listings()->with('category'))
            ->when($term !== '', fn ($q) => $q->where('listings.name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when(in_array($status, Listing::STATUSES, true), fn ($q) => $q->where('listings.status', $status));

        return $sort === 'newest'
            ? $query->latest('listings.id')
            : $query->orderByDesc($sort)->orderByDesc('listings.id');
    }

    /** Top listings by revenue, units sold or views (only listings with a non-zero value). */
    public function ranking(string $metric, int $limit = 5): Collection
    {
        $metric = isset(self::RANKINGS[$metric]) ? $metric : 'revenue';

        return $this->withMetrics($this->listings())
            ->orderByDesc($metric)
            ->orderByDesc('listings.id')
            ->limit($limit)
            ->get()
            ->filter(fn (Listing $l) => (float) $l->$metric > 0)
            ->values();
    }

    /** One listing of this seller with its metrics for the period. */
    public function listingWithMetrics(int $id): ?Listing
    {
        return $this->withMetrics($this->listings()->with('category'))->whereKey($id)->first();
    }

    // ---------------------------------------------------------------------
    // Orders
    // ---------------------------------------------------------------------

    /**
     * The seller's orders in the period: their own items only, never other sellers' items.
     * The buyer is shown by name only (as in the seller's order notifications).
     *
     * @param  array{status?: string, payment?: string}  $filters
     */
    public function orderQuery(array $filters = []): Builder
    {
        $status = $filters['status'] ?? null;
        $payment = $filters['payment'] ?? null;

        return $this->sellerOrders()
            ->whereBetween('o.created_at', [$this->period->from, $this->period->to])
            ->when($status === 'processing', fn ($q) => $q->whereIn('o.status', ['confirmed', 'shipped']))
            ->when($status !== 'processing' && array_key_exists((string) $status, Order::TRANSITIONS), fn ($q) => $q->where('o.status', $status))
            ->when(in_array($payment, Transaction::STATUSES, true), fn ($q) => $q->where('t.status', $payment));
    }

    public function orderTable(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return $this->orderQuery($filters)->paginate($perPage, ['*'], 'opage')->withQueryString();
    }

    // ---------------------------------------------------------------------
    // Recent activity
    // ---------------------------------------------------------------------

    /** Latest orders, payments, messages and wishlist additions, newest first. */
    public function recentActivity(int $limit = 8): Collection
    {
        $orders = $this->sellerOrders()->limit($limit)->get()->map(fn ($o) => [
            'at' => CarbonImmutable::parse($o->created_at),
            'icon' => 'bag',
            'title' => "New order #{$o->id}",
            'text' => "{$o->buyer_name} ordered ".$this->productText($o).' · '.Format::money($o->amount),
            'status' => $o->status,
            'url' => null,
        ]);

        $payments = DB::table('transactions as t')
            ->join('order_items as oi', 'oi.order_id', '=', 't.order_id')
            ->join('listings as l', 'l.id', '=', 'oi.listing_id')
            ->where('l.seller_id', $this->seller->id)
            ->when($this->listingId, fn ($q) => $q->where('l.id', $this->listingId))
            ->where('t.status', 'completed')
            ->whereNotNull('t.paid_at')
            ->groupBy('t.id', 't.order_id', 't.paid_at')
            ->select(['t.order_id', 't.paid_at'])
            ->selectRaw('SUM(oi.unit_price * oi.quantity) AS amount')
            ->orderByDesc('t.paid_at')
            ->limit($limit)
            ->get()
            ->map(fn ($t) => [
                'at' => CarbonImmutable::parse($t->paid_at),
                'icon' => 'receipt',
                'title' => "Payment completed for order #{$t->order_id}",
                'text' => Format::money($t->amount).' for your items',
                'status' => null,
                'url' => null,
            ]);

        $messages = Message::query()
            ->with(['sender:id,name', 'listing:id,name'])
            ->where('recipient_id', $this->seller->id)
            ->when($this->listingId, fn ($q) => $q->where('listing_id', $this->listingId))
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Message $m) => [
                'at' => CarbonImmutable::parse($m->created_at),
                'icon' => 'chat',
                'title' => 'Message from '.($m->sender?->name ?? 'a buyer'),
                'text' => $m->listing ? "About {$m->listing->name}" : 'Direct message',
                'status' => null,
                'url' => $m->sender ? route('messages.show', $m->sender_id) : null,
            ]);

        $saves = ListingEvent::query()
            ->with('listing:id,name')
            ->where('type', ListingEvent::TYPE_WISHLIST)
            ->whereIn('listing_id', $this->listings()->select('id'))
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(fn (ListingEvent $e) => [
                'at' => CarbonImmutable::parse($e->created_at),
                'icon' => 'heart',
                'title' => 'Added to a wishlist / cart',
                // Sellers are not told who saved a listing.
                'text' => $e->listing?->name ?? 'A listing',
                'status' => null,
                'url' => null,
            ]);

        return $orders->concat($payments)->concat($messages)->concat($saves)
            ->sortByDesc(fn ($item) => $item['at']->getTimestamp())
            ->take($limit)
            ->values();
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /** When each event type was first recorded anywhere (tracking start), by type. */
    public function trackingSince(): array
    {
        return $this->trackingSince ??= ListingEvent::query()
            ->selectRaw('type, MIN(created_at) AS first_at')
            ->groupBy('type')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->type => CarbonImmutable::parse($row->first_at)])
            ->all();
    }

    /** True when tracking of this event type had started by $from. */
    public function tracks(string $type, CarbonInterface $from): bool
    {
        $since = $this->trackingSince()[$type] ?? null;

        return $since !== null && $since->lessThanOrEqualTo($from);
    }

    public function productText(object $order): string
    {
        $more = (int) $order->line_count - 1;

        return $order->product.($more > 0 ? " + {$more} more" : '');
    }

    private function listings(): EloquentBuilder
    {
        return Listing::query()
            ->where('listings.seller_id', $this->seller->id)
            ->when($this->listingId, fn ($q) => $q->where('listings.id', $this->listingId));
    }

    /** The seller's order items in a date range, with their order and payment. */
    private function items(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return DB::table('order_items as oi')
            ->join('listings as l', 'l.id', '=', 'oi.listing_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->leftJoin('transactions as t', 't.order_id', '=', 'o.id')
            ->where('l.seller_id', $this->seller->id)
            ->when($this->listingId, fn ($q) => $q->where('l.id', $this->listingId))
            ->whereBetween('o.created_at', [$from, $to]);
    }

    /** One row per order containing the seller's items, newest first. */
    private function sellerOrders(): Builder
    {
        return DB::table('orders as o')
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('listings as l', 'l.id', '=', 'oi.listing_id')
            ->join('users as b', 'b.id', '=', 'o.user_id')
            ->leftJoin('transactions as t', 't.order_id', '=', 'o.id')
            ->where('l.seller_id', $this->seller->id)
            ->when($this->listingId, fn ($q) => $q->where('l.id', $this->listingId))
            ->groupBy('o.id', 'o.created_at', 'o.status', 't.status', 'b.id', 'b.name')
            ->select(['o.id', 'o.created_at', 'o.status', 't.status as payment_status', 'b.id as buyer_id', 'b.name as buyer_name'])
            ->selectRaw('SUM(oi.quantity) AS quantity, SUM(oi.unit_price * oi.quantity) AS amount, COUNT(*) AS line_count, MIN(oi.name) AS product')
            ->orderByDesc('o.created_at')
            ->orderByDesc('o.id');
    }

    private function events(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return DB::table('listing_events as e')
            ->join('listings as l', 'l.id', '=', 'e.listing_id')
            ->where('l.seller_id', $this->seller->id)
            ->when($this->listingId, fn ($q) => $q->where('l.id', $this->listingId))
            ->whereBetween('e.created_at', [$from, $to]);
    }

    private function eventCount(string $type, CarbonInterface $from, CarbonInterface $to): int
    {
        return $this->events($from, $to)->where('e.type', $type)->count();
    }

    /** Adds views_count, wishlist_count, orders_count, units_sold and revenue for the period. */
    private function withMetrics(EloquentBuilder $query): EloquentBuilder
    {
        $range = [$this->period->from, $this->period->to];

        $items = fn () => DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereColumn('oi.listing_id', 'listings.id')
            ->whereBetween('o.created_at', $range);
        $paid = fn () => $items()
            ->join('transactions as t', 't.order_id', '=', 'o.id')
            ->where('t.status', 'completed');
        $events = fn (string $type) => DB::table('listing_events as e')
            ->whereColumn('e.listing_id', 'listings.id')
            ->where('e.type', $type)
            ->whereBetween('e.created_at', $range)
            ->selectRaw('COUNT(*)');

        return $query->select('listings.*')
            ->selectSub($events(ListingEvent::TYPE_VIEW), 'views_count')
            ->selectSub($events(ListingEvent::TYPE_WISHLIST), 'wishlist_count')
            ->selectSub($items()->selectRaw('COUNT(DISTINCT oi.order_id)'), 'orders_count')
            ->selectSub($paid()->selectRaw('COALESCE(SUM(oi.quantity), 0)'), 'units_sold')
            ->selectSub($paid()->selectRaw('COALESCE(SUM(oi.unit_price * oi.quantity), 0)'), 'revenue');
    }

    /** @return list<int> up to three listings with the most revenue in the period */
    private function topListingIds(): array
    {
        return $this->ranking('revenue', 3)->pluck('id')->all();
    }

    /**
     * Visual indicators for one listing row.
     *
     * @return list<array{0: string, 1: string, 2: string}> label, tone, explanation
     */
    private function flags(Listing $listing, array $top, bool $viewsCovered): array
    {
        $flags = [];
        $views = (int) $listing->views_count;
        $orders = (int) $listing->orders_count;

        if (in_array($listing->id, $top, true)) {
            $flags[] = ['Top performer', 'success', 'One of your three highest-earning listings in this period'];
        }
        if ($listing->status === 'sold' || ($listing->status === 'active' && (int) $listing->quantity === 0)) {
            $flags[] = ['Sold out', 'neutral', 'No stock left for buyers to order'];
        } elseif ($listing->status === 'active' && (int) $listing->quantity <= Listing::LOW_STOCK_THRESHOLD) {
            $flags[] = ['Low stock', 'warning', 'Only '.$listing->quantity.' left'];
        }
        if ($listing->status === 'inactive') {
            $flags[] = ['Needs attention', 'warning', 'Inactive listings are hidden from buyers'];
        } elseif ($views >= 10 && $orders === 0) {
            $flags[] = ['Needs attention', 'warning', "$views views but no orders in this period – check the price and photos"];
        } elseif ($viewsCovered && $listing->status === 'active' && $listing->created_at?->lt(now()->subDays(7))
            && $views < 3 && $orders === 0 && (int) $listing->wishlist_count === 0) {
            $flags[] = ['Low engagement', 'info', 'Fewer than 3 views and no saves or orders in this period'];
        }

        return $flags;
    }

    private function change(float $now, float $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }
}
