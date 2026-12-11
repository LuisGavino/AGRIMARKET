<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Transaction;
use App\Services\SellerReports;
use App\Support\Format;
use App\Support\ReportPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "All reports": the signed-in seller's analytics. Every query is limited to the
 * seller's own listings inside SellerReports; nothing here takes a seller id from input.
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $period = ReportPeriod::fromRequest($request);
        $reports = new SellerReports($request->user(), $period);
        $listingFilters = $this->listingFilters($request);
        $orderFilters = $this->orderFilters($request);
        $rank = $this->string($request, 'rank', array_keys(SellerReports::RANKINGS)) ?? 'revenue';

        return view('seller.reports.index', [
            'period' => $period,
            'listing' => null,
            'overview' => $reports->overview(),
            'sales' => $reports->salesChart(),
            'engagement' => $reports->engagement(),
            'listings' => $reports->listingTable($listingFilters),
            'listingFilters' => $listingFilters,
            'ranking' => $reports->ranking($rank),
            'rank' => $rank,
            'orders' => $reports->orderTable($orderFilters),
            'orderFilters' => $orderFilters,
            'activity' => $reports->recentActivity(),
            'reports' => $reports,
        ]);
    }

    /** The same report limited to one of the seller's listings. */
    public function listing(Request $request, Listing $listing): View
    {
        abort_unless($listing->seller_id === $request->user()->id, 403);

        $period = ReportPeriod::fromRequest($request);
        $reports = new SellerReports($request->user(), $period, $listing->id);
        $orderFilters = $this->orderFilters($request);

        return view('seller.reports.index', [
            'period' => $period,
            'listing' => $reports->listingWithMetrics($listing->id),
            'overview' => $reports->overview(),
            'sales' => $reports->salesChart(),
            'engagement' => $reports->engagement(),
            'orders' => $reports->orderTable($orderFilters),
            'orderFilters' => $orderFilters,
            'activity' => $reports->recentActivity(),
            'reports' => $reports,
        ]);
    }

    /** CSV of the orders or listings report, with the filters currently on screen. */
    public function export(Request $request, string $report): StreamedResponse
    {
        $period = ReportPeriod::fromRequest($request);
        $reports = new SellerReports($request->user(), $period);
        $name = "agrimarket-{$report}-{$period->from->format('Ymd')}-{$period->to->format('Ymd')}.csv";

        if ($report === 'orders') {
            $header = ['Order ID', 'Order date', 'Products', 'Buyer', 'Quantity', 'Your items total (PHP)', 'Payment status', 'Order status'];
            $rows = $reports->orderQuery($this->orderFilters($request))->cursor()->map(fn ($o) => [
                $o->id,
                Format::date($o->created_at, true),
                $reports->productText($o),
                $o->buyer_name,
                (int) $o->quantity,
                number_format((float) $o->amount, 2, '.', ''),
                ucfirst((string) ($o->payment_status ?? '—')),
                ucfirst($o->status),
            ]);
        } else {
            $header = ['Listing', 'Type', 'Status', 'Price (PHP)', 'Stock', 'Views', 'Wishlist / cart adds', 'Orders', 'Units sold', 'Revenue (PHP)'];
            $rows = $reports->listingQuery($this->listingFilters($request))->cursor()->map(fn (Listing $l) => [
                $l->name,
                Listing::TYPES[$l->type]['label'] ?? $l->type,
                ucfirst($l->status),
                number_format((float) $l->price, 2, '.', ''),
                (int) $l->quantity,
                (int) $l->views_count,
                (int) $l->wishlist_count,
                (int) $l->orders_count,
                (int) $l->units_sold,
                number_format((float) $l->revenue, 2, '.', ''),
            ]);
        }

        return response()->streamDownload(function () use ($header, $rows, $period) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₱ and accents correctly
            fputcsv($out, ['Period', $period->label().' ('.$period->from->format('Y-m-d').' to '.$period->to->format('Y-m-d').')']);
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map([$this, 'safeCell'], $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops a listing or buyer name from running as a formula in a spreadsheet. */
    public function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function listingFilters(Request $request): array
    {
        return array_filter([
            'q' => is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : null,
            'status' => $this->string($request, 'status', Listing::STATUSES),
            'sort' => $this->string($request, 'sort', array_keys(SellerReports::LISTING_SORTS)),
        ], fn ($v) => $v !== null && $v !== '');
    }

    private function orderFilters(Request $request): array
    {
        return array_filter([
            'status' => $this->string($request, 'order_status', array_keys(SellerReports::ORDER_STATUS_FILTERS)),
            'payment' => $this->string($request, 'payment', Transaction::STATUSES),
        ]);
    }

    private function string(Request $request, string $key, array $allowed): ?string
    {
        $value = $request->query($key);

        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }
}
