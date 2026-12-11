@extends('layouts.seller')

@section('title', ($listing ? $listing->name.' – Listing report' : 'All Reports').' – AgriMarket')

@use('App\Models\Listing')
@use('App\Services\SellerReports')
@use('App\Support\Format')
@use('App\Support\ReportPeriod')
@use('Illuminate\Support\Str')

@php
    $t = $overview['totals'];
    $days = $period->days();
    $here = url()->current();
    $periodQuery = $period->query();
    $keep = fn (array $except = []) => collect(request()->query())->except(array_merge(['range', 'from', 'to', 'group'], $except))->filter(fn ($v) => is_string($v));
    $since = $engagement['trackingSince'];
    $viewsSince = $since['view'] ?? null;
@endphp

@section('seller_content')
<div class="reports">
    <div class="seller__head reports__head">
        <div>
            @if ($listing)
                <a href="{{ route('seller.reports', $periodQuery) }}" class="back-link"><x-icon name="arrow-left" :size="16" /> All reports</a>
                <h1>{{ $listing->name }}</h1>
            @else
                <h1>All Reports</h1>
            @endif
            <p class="reports__sub">
                {{ $period->label() }} &middot; {{ Format::date($period->from) }} – {{ Format::date($period->to) }}
            </p>
        </div>
        @unless ($listing)
            <div class="reports__actions">
                <a class="btn btn--secondary btn--sm" href="{{ route('seller.reports.export', ['report' => 'orders'] + $periodQuery + array_filter(['order_status' => $orderFilters['status'] ?? null, 'payment' => $orderFilters['payment'] ?? null])) }}"><x-icon name="file" :size="16" /> Export orders (CSV)</a>
                <a class="btn btn--secondary btn--sm" href="{{ route('seller.reports.export', ['report' => 'listings'] + $periodQuery + $listingFilters) }}"><x-icon name="file" :size="16" /> Export listings (CSV)</a>
            </div>
        @endunless
    </div>

    {{-- Period filter: drives every figure on the page ---------------------------------- --}}
    <form method="get" action="{{ $here }}" class="report-filters" data-report-filters>
        @foreach ($keep(['lpage', 'opage']) as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <label class="report-filters__field">
            <span>Date range</span>
            <select name="range" data-range>
                @foreach (ReportPeriod::PRESETS as $value => $text)
                    <option value="{{ $value }}" @selected($period->preset === $value)>{{ $text }}</option>
                @endforeach
            </select>
        </label>
        <div class="report-filters__custom" data-custom-range @if ($period->preset !== 'custom') hidden @endif>
            <label class="report-filters__field"><span>From</span>
                <input type="date" name="from" value="{{ $period->from->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}">
            </label>
            <label class="report-filters__field"><span>To</span>
                <input type="date" name="to" value="{{ $period->to->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}">
            </label>
        </div>
        <fieldset class="seg" aria-label="Group chart by">
            @foreach (ReportPeriod::GROUPINGS as $value => $text)
                <label @class(['seg__item', 'is-on' => $period->grouping === $value])>
                    <input type="radio" name="group" value="{{ $value }}" @checked($period->grouping === $value)> {{ $text }}
                </label>
            @endforeach
        </fieldset>
        <button type="submit" class="btn btn--primary btn--sm" data-apply>Apply</button>
    </form>

    @if ($listing)
        <section class="panel listing-hero">
            <img src="{{ $listing->imageUrl() }}" alt="" class="listing-hero__img">
            <div class="listing-hero__main">
                <div class="listing-hero__row">
                    <x-status-badge :status="$listing->status" />
                    <span class="muted">{{ Listing::TYPES[$listing->type]['label'] ?? '' }} &middot; {{ $listing->category?->name ?? 'Uncategorized' }}</span>
                </div>
                <x-price :amount="$listing->price" class="listing-hero__price" />
                <div class="muted">{{ number_format($listing->quantity) }} in stock &middot; listed <x-date :value="$listing->created_at" /></div>
            </div>
            <div class="listing-hero__actions">
                <a href="{{ route('seller.edit', $listing) }}" class="btn btn--secondary btn--sm"><x-icon name="edit" :size="16" /> Edit listing</a>
                @if ($listing->status === 'active')
                    <a href="{{ route('products.show', $listing) }}" class="btn btn--secondary btn--sm"><x-icon name="eye" :size="16" /> View public page</a>
                @endif
            </div>
        </section>
    @endif

    {{-- A. Performance overview ----------------------------------------------------------- --}}
    <section aria-labelledby="overview-title">
        <h2 id="overview-title" class="reports__title">Performance overview</h2>
        <div class="kpi-grid">
            <article class="kpi">
                <div class="kpi__icon"><x-icon name="receipt" :size="20" /></div>
                <div class="kpi__label">Total revenue</div>
                <div class="kpi__value">{{ Format::money($t['revenue']) }} @include('seller.reports._delta', ['change' => $overview['changes']['revenue']])</div>
                <p class="kpi__desc">From {{ number_format($t['paid_orders']) }} paid {{ Str::plural('order', $t['paid_orders']) }}. Excludes shipping.</p>
            </article>
            <article class="kpi">
                <div class="kpi__icon"><x-icon name="bag" :size="20" /></div>
                <div class="kpi__label">Total orders</div>
                <div class="kpi__value">{{ number_format($t['orders']) }} @include('seller.reports._delta', ['change' => $overview['changes']['orders']])</div>
                <p class="kpi__desc">{{ number_format($t['completed']) }} completed &middot; {{ number_format($t['pending'] + $t['processing']) }} open &middot; {{ number_format($t['cancelled']) }} cancelled</p>
            </article>
            @if ($listing)
                <article class="kpi">
                    <div class="kpi__icon"><x-icon name="tag" :size="20" /></div>
                    <div class="kpi__label">Stock left</div>
                    <div class="kpi__value">{{ number_format($listing->quantity) }}</div>
                    <p class="kpi__desc">{{ $listing->status === 'active' ? 'Visible to buyers' : 'Not visible to buyers ('.$listing->status.')' }}</p>
                </article>
            @else
                <article class="kpi">
                    <div class="kpi__icon"><x-icon name="tag" :size="20" /></div>
                    <div class="kpi__label">Active listings</div>
                    <div class="kpi__value">{{ number_format($overview['activeListings']) }}</div>
                    <p class="kpi__desc">Of {{ number_format($overview['allListings']) }} {{ Str::plural('listing', $overview['allListings']) }} in total. Right now, not limited to the period.</p>
                </article>
            @endif
            <article class="kpi">
                <div class="kpi__icon"><x-icon name="eye" :size="20" /></div>
                <div class="kpi__label">Product views</div>
                @if ($viewsSince)
                    <div class="kpi__value">{{ number_format($overview['views']) }} @include('seller.reports._delta', ['change' => $overview['changes']['views']])</div>
                    <p class="kpi__desc">Product page visits by buyers. Counted since {{ Format::date($viewsSince) }}.</p>
                @else
                    <div class="kpi__value kpi__value--na">0</div>
                    <p class="kpi__desc">View counting has just started. Visits to your product pages will show here.</p>
                @endif
            </article>
            <article class="kpi">
                <div class="kpi__icon"><x-icon name="package" :size="20" /></div>
                <div class="kpi__label">Products sold</div>
                <div class="kpi__value">{{ number_format($t['units']) }} @include('seller.reports._delta', ['change' => $overview['changes']['units']])</div>
                <p class="kpi__desc">Units in orders whose payment is completed.</p>
            </article>
            <article class="kpi">
                <div class="kpi__icon"><x-icon name="smile" :size="20" /></div>
                <div class="kpi__label">Seller rating</div>
                <div class="kpi__value kpi__value--na">—</div>
                <p class="kpi__desc">No reviews yet: AgriMarket does not collect buyer reviews, so there is no rating to show.</p>
            </article>
        </div>
    </section>

    {{-- B. Sales and revenue ------------------------------------------------------------- --}}
    <section class="panel" aria-labelledby="sales-title">
        <div class="panel__head">
            <div>
                <h2 id="sales-title" class="panel__title">Sales and revenue</h2>
                <p class="panel__note">By order date, {{ strtolower(ReportPeriod::GROUPINGS[$period->grouping]) }}. Revenue and units count paid orders only.</p>
            </div>
            <div class="seg seg--tabs" role="group" aria-label="Chart metric" data-chart-tabs="sales-chart">
                <button type="button" class="seg__item is-on" data-series="revenue" data-kind="area" aria-pressed="true">Revenue</button>
                <button type="button" class="seg__item" data-series="units" data-kind="bar" aria-pressed="false">Units sold</button>
                <button type="button" class="seg__item" data-series="orders" data-kind="bar" aria-pressed="false">Orders</button>
                <button type="button" class="seg__item" data-series="aov" data-kind="line" aria-pressed="false">Avg. order value</button>
            </div>
        </div>
        <dl class="figures">
            <div><dt>Revenue</dt><dd>{{ Format::money($t['revenue']) }}</dd></div>
            <div><dt>Average order value</dt><dd>{{ $t['aov'] === null ? '—' : Format::money($t['aov']) }}</dd></div>
            <div><dt>Order value (not cancelled)</dt><dd>{{ Format::money($t['gross']) }}</dd></div>
            <div><dt>Units sold</dt><dd>{{ number_format($t['units']) }}</dd></div>
        </dl>
        @include('seller.reports._chart', [
            'id' => 'sales-chart', 'data' => $sales, 'series' => 'revenue', 'kind' => 'area',
            'label' => 'Sales over time for '.$period->label(),
            'empty' => 'No orders in this period yet.',
        ])
    </section>

    {{-- D. Buyer engagement -------------------------------------------------------------- --}}
    <section class="panel" aria-labelledby="engagement-title">
        <div class="panel__head">
            <div>
                <h2 id="engagement-title" class="panel__title">Buyer engagement</h2>
                <p class="panel__note">
                    How buyers interact with your {{ $listing ? 'listing' : 'listings' }}.
                    @if ($viewsSince) Views and wishlist adds are counted since {{ Format::date($viewsSince) }}. @else Views and wishlist adds are counted from now on. @endif
                    On AgriMarket the wishlist is also the cart, so one figure covers both.
                </p>
            </div>
        </div>
        <div class="mini-grid">
            <div class="mini"><span class="mini__label"><x-icon name="eye" :size="16" /> Product views</span><b>{{ number_format($engagement['views']) }}</b></div>
            <div class="mini"><span class="mini__label"><x-icon name="heart" :size="16" /> Wishlist / cart adds</span><b>{{ number_format($engagement['wishlist']) }}</b></div>
            <div class="mini"><span class="mini__label"><x-icon name="chat" :size="16" /> Buyer inquiries</span><b>{{ number_format($engagement['inquiries']) }}</b><small>Buyers who messaged about a listing</small></div>
            <div class="mini"><span class="mini__label"><x-icon name="mail" :size="16" /> Messages received</span><b>{{ number_format($engagement['messages']) }}</b></div>
            <div class="mini"><span class="mini__label"><x-icon name="circle-check" :size="16" /> Completed purchases</span><b>{{ number_format($engagement['purchases']) }}</b><small>Paid orders</small></div>
            <div class="mini">
                <span class="mini__label"><x-icon name="trending-up" :size="16" /> Purchase conversion</span>
                @php $c = $engagement['conversion']; @endphp
                @if ($c && $c['rate'] !== null)
                    <b>{{ number_format($c['rate'], 1) }}%</b>
                    <small>{{ number_format($c['purchases']) }} paid orders ÷ {{ number_format($c['views']) }} views @if ($c['partial'])since {{ Format::date($c['from']) }}@endif</small>
                @else
                    <b class="kpi__value--na">—</b>
                    <small>Needs product views to calculate</small>
                @endif
            </div>
        </div>
        @include('seller.reports._chart', [
            'id' => 'engagement-chart', 'data' => $engagement['chart'], 'series' => 'views,wishlist,purchases', 'kind' => 'line',
            'label' => 'Views, wishlist adds and paid orders over time',
            'empty' => 'No buyer activity in this period yet.',
        ])
    </section>

    <div class="reports__split">
        @unless ($listing)
            {{-- F. Top performing listings ----------------------------------------------- --}}
            <section class="panel" aria-labelledby="top-title">
                <div class="panel__head">
                    <h2 id="top-title" class="panel__title">Top performing listings</h2>
                    <nav class="seg seg--tabs" aria-label="Rank by">
                        @foreach (SellerReports::RANKINGS as $key => $text)
                            <a href="{{ request()->fullUrlWithQuery(['rank' => $key]) }}#top-title" @class(['seg__item', 'is-on' => $rank === $key]) @if ($rank === $key) aria-current="true" @endif>{{ $text }}</a>
                        @endforeach
                    </nav>
                </div>
                @if ($ranking->isEmpty())
                    <p class="panel__empty">No {{ strtolower(SellerReports::RANKINGS[$rank]) }} in this period yet.</p>
                @else
                    @php $best = max(1, (float) $ranking->first()->$rank); @endphp
                    <ol class="rank-list">
                        @foreach ($ranking as $item)
                            @php $value = (float) $item->$rank; @endphp
                            <li class="rank">
                                <span class="rank__no">{{ $loop->iteration }}</span>
                                <img src="{{ $item->imageUrl() }}" alt="" class="rank__img">
                                <div class="rank__main">
                                    <a href="{{ route('seller.reports.listing', [$item] + $periodQuery) }}" class="strong-link">{{ $item->name }}</a>
                                    <div class="rank__bar"><i style="width: {{ max(2, round($value / $best * 100)) }}%"></i></div>
                                </div>
                                <b class="rank__value">{{ $rank === 'revenue' ? Format::money($value) : number_format($value) }}</b>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endunless

        {{-- Recent activity ----------------------------------------------------------------- --}}
        <section class="panel" aria-labelledby="activity-title">
            <h2 id="activity-title" class="panel__title">Recent activity</h2>
            @if ($activity->isEmpty())
                <p class="panel__empty">Nothing yet. New orders, payments, messages and wishlist adds will show here.</p>
            @else
                <ul class="activity">
                    @foreach ($activity as $item)
                        <li class="activity__item">
                            <span class="activity__icon"><x-icon :name="$item['icon']" :size="16" /></span>
                            <div class="activity__main">
                                <div class="activity__title">
                                    @if ($item['url'])<a href="{{ $item['url'] }}" class="strong-link">{{ $item['title'] }}</a>@else{{ $item['title'] }}@endif
                                    @if ($item['status'])<x-status-badge :status="$item['status']" />@endif
                                </div>
                                <div class="activity__text">{{ $item['text'] }}</div>
                            </div>
                            <time class="activity__time" datetime="{{ $item['at']->toIso8601String() }}" title="{{ Format::date($item['at'], true) }}">{{ $item['at']->diffForHumans(short: true) }}</time>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @unless ($listing)
        {{-- C. Listing performance ------------------------------------------------------ --}}
        <section class="panel panel--flush" id="listing-performance" aria-labelledby="listings-title">
            <div class="panel__head panel__head--pad">
                <div>
                    <h2 id="listings-title" class="panel__title">Listing performance</h2>
                    <p class="panel__note">Views, adds, orders, sales and revenue for {{ strtolower($period->label()) }}. Select a listing for its own report.</p>
                </div>
                <form method="get" action="{{ $here }}#listing-performance" class="table-filters">
                    @foreach ($keep(['q', 'status', 'sort', 'lpage']) as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    @foreach ($periodQuery as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                    <label class="sr-only" for="listing-q">Search listings</label>
                    <input id="listing-q" type="search" name="q" value="{{ $listingFilters['q'] ?? '' }}" placeholder="Search by product name" class="table-filters__search">
                    <label class="sr-only" for="listing-status">Status</label>
                    <select id="listing-status" name="status" data-autosubmit>
                        <option value="">All statuses</option>
                        @foreach (Listing::STATUSES as $s)
                            <option value="{{ $s }}" @selected(($listingFilters['status'] ?? null) === $s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="listing-sort">Sort by</label>
                    <select id="listing-sort" name="sort" data-autosubmit>
                        @foreach (SellerReports::LISTING_SORTS as $key => $text)
                            <option value="{{ $key }}" @selected(($listingFilters['sort'] ?? 'revenue') === $key)>Sort: {{ $text }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn--secondary btn--sm"><x-icon name="search" :size="16" /> Search</button>
                </form>
            </div>

            @if ($listings->isEmpty())
                <x-empty-state icon="tag" :title="$overview['allListings'] ? 'No listings match' : 'You have no listings yet'"
                    :text="$overview['allListings'] ? 'Try another name or status.' : 'Create a listing and its performance will show here.'"
                    :action="$overview['allListings'] ? null : 'Create a listing'" :href="$overview['allListings'] ? null : route('seller.choose-type')" />
            @else
                @php
                    $sortLink = fn (string $key) => request()->fullUrlWithQuery(['sort' => $key, 'lpage' => null]).'#listing-performance';
                    $current = $listingFilters['sort'] ?? 'revenue';
                @endphp
                <div class="table-wrap">
                    <table class="data-table perf-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th class="num">Price</th>
                                <th>Status</th>
                                @foreach (['views_count' => 'Views', 'wishlist_count' => 'Wishlist', 'orders_count' => 'Orders', 'units_sold' => 'Sales', 'revenue' => 'Revenue'] as $key => $text)
                                    <th class="num" @if ($current === $key) aria-sort="descending" @endif>
                                        @if ($key === 'wishlist_count')
                                            {{ $text }}
                                        @else
                                            <a href="{{ $sortLink($key) }}" @class(['th-sort', 'is-on' => $current === $key])>{{ $text }} @if ($current === $key)<x-icon name="chevron-down" :size="12" />@endif</a>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($listings as $row)
                                <tr>
                                    <td>
                                        <div class="item-cell">
                                            <img src="{{ $row->imageUrl() }}" alt="">
                                            <div>
                                                <a href="{{ route('seller.reports.listing', [$row] + $periodQuery) }}" class="strong-link">{{ $row->name }}</a>
                                                <div class="muted perf-table__meta">{{ number_format($row->quantity) }} in stock</div>
                                                @if ($row->flags)
                                                    <div class="flags">
                                                        @foreach ($row->flags as $flag)
                                                            <span class="flag flag--{{ $flag[1] }}" title="{{ $flag[2] }}">{{ $flag[0] }}<span class="sr-only">: {{ $flag[2] }}</span></span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="num"><x-price :amount="$row->price" /></td>
                                    <td><x-status-badge :status="$row->status" /></td>
                                    <td class="num">{{ number_format((int) $row->views_count) }}</td>
                                    <td class="num">{{ number_format((int) $row->wishlist_count) }}</td>
                                    <td class="num">{{ number_format((int) $row->orders_count) }}</td>
                                    <td class="num">{{ number_format((int) $row->units_sold) }}</td>
                                    <td class="num"><b>{{ Format::money($row->revenue) }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="panel__foot"><x-pagination :paginator="$listings->fragment('listing-performance')" /></div>
            @endif
        </section>
    @endunless

    {{-- E. Orders and sales ------------------------------------------------------------ --}}
    <section class="panel panel--flush" id="order-report" aria-labelledby="orders-title">
        <div class="panel__head panel__head--pad">
            <div>
                <h2 id="orders-title" class="panel__title">Orders and sales</h2>
                <p class="panel__note">Orders placed in this period that include your {{ $listing ? 'listing' : 'listings' }}. Amounts are your items only.</p>
            </div>
            <form method="get" action="{{ $here }}#order-report" class="table-filters">
                @foreach ($keep(['order_status', 'payment', 'opage']) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                @foreach ($periodQuery as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
                <label class="sr-only" for="order-status">Order status</label>
                <select id="order-status" name="order_status" data-autosubmit>
                    <option value="">All order statuses</option>
                    @foreach (SellerReports::ORDER_STATUS_FILTERS as $key => $text)
                        <option value="{{ $key }}" @selected(($orderFilters['status'] ?? null) === $key)>{{ $text }}</option>
                    @endforeach
                </select>
                <label class="sr-only" for="order-payment">Payment status</label>
                <select id="order-payment" name="payment" data-autosubmit>
                    <option value="">All payment statuses</option>
                    @foreach (\App\Models\Transaction::STATUSES as $s)
                        <option value="{{ $s }}" @selected(($orderFilters['payment'] ?? null) === $s)>Payment {{ $s }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="btn btn--secondary btn--sm">Filter</button></noscript>
            </form>
        </div>

        <div class="order-stats">
            <div><span>Total</span><b>{{ number_format($t['orders']) }}</b></div>
            <div><span><i class="dot dot--warning"></i>Pending</span><b>{{ number_format($t['pending']) }}</b></div>
            <div><span><i class="dot dot--info"></i>Processing</span><b>{{ number_format($t['processing']) }}</b></div>
            <div><span><i class="dot dot--success"></i>Completed</span><b>{{ number_format($t['completed']) }}</b></div>
            <div><span><i class="dot dot--neutral"></i>Cancelled</span><b>{{ number_format($t['cancelled']) }}</b></div>
            <div><span>Total sales</span><b>{{ Format::money($t['revenue']) }}</b></div>
            <div><span>Avg. order value</span><b>{{ $t['aov'] === null ? '—' : Format::money($t['aov']) }}</b></div>
        </div>

        @if ($orders->isEmpty())
            <p class="panel__empty panel__empty--pad">No orders match this period and these filters.</p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Product</th>
                            <th>Buyer</th>
                            <th>Date</th>
                            <th class="num">Qty</th>
                            <th class="num">Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><b>#{{ $order->id }}</b></td>
                                <td>{{ $reports->productText($order) }}</td>
                                <td><a href="{{ route('messages.show', $order->buyer_id) }}" class="strong-link" title="Message {{ $order->buyer_name }}">{{ $order->buyer_name }}</a></td>
                                <td><x-date :value="$order->created_at" /></td>
                                <td class="num">{{ number_format((int) $order->quantity) }}</td>
                                <td class="num">{{ Format::money($order->amount) }}</td>
                                <td>@if ($order->payment_status)<x-status-badge :status="$order->payment_status" />@else — @endif</td>
                                <td><x-status-badge :status="$order->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="panel__foot"><x-pagination :paginator="$orders->fragment('order-report')" /></div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/seller-reports.js') }}" defer></script>
@endpush
