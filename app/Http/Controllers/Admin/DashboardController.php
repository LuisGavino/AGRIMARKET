<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only figures for the admin dashboard. Cancelled orders never count as sales. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $lastWeek = $request->query('week') === 'last';
        $start = now()->startOfWeek(CarbonInterface::SUNDAY);
        if ($lastWeek) {
            $start = $start->subWeek();
        }

        $daily = $this->dailySales($start->copy(), 7);
        $recent = $this->dailySales(today()->subDays(27), 28);

        // Chart geometry: 884 x 292 SVG units.
        $max = $this->niceMax(max($daily));
        $x = [15, 156, 297, 439, 583, 719, 852];
        $points = [];
        foreach ($daily as $i => $amount) {
            $points[] = ['x' => $x[$i], 'y' => round(292 - ($amount / $max) * 282, 1), 'amount' => $amount];
        }

        $term = $request->query('product');
        $term = is_string($term) ? trim($term) : '';

        return view('admin.dashboard', [
            'stats' => [
                $this->stat('Total Listings', Listing::query()),
                $this->stat('Total Orders', Order::query()),
                $this->stat('Registered Users', User::query()),
                $this->stat('Livestock Listed', Listing::ofType(Listing::TYPE_LIVESTOCK)),
                $this->stat('Services Listed', Listing::ofType(Listing::TYPE_SERVICE)),
                $this->stat('Produce Listed', Listing::ofType(Listing::TYPE_PRODUCE)),
            ],
            'lastWeek' => $lastWeek,
            'points' => $points,
            'max' => $max,
            'weekTotals' => [
                'Total Sales' => array_sum($daily),
                'Total Listings' => Listing::whereBetween('created_at', [$start, $start->copy()->addDays(7)->subSecond()])->count(),
                'Total Users' => User::whereBetween('created_at', [$start, $start->copy()->addDays(7)->subSecond()])->count(),
                'Total Orders' => Order::whereBetween('created_at', [$start, $start->copy()->addDays(7)->subSecond()])->count(),
            ],
            'totalSales' => (float) Order::where('status', '!=', 'cancelled')->sum('total'),
            'weekSales' => array_sum($this->dailySales(today()->subDays(6), 7)),
            'bars' => array_map(fn ($v) => max($recent) > 0 ? (int) round($v / max($recent) * 38) + 10 : 10, $recent),
            'topProducts' => OrderItem::query()
                ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->selectRaw('listing_id, name, SUM(quantity) as sold, MAX(unit_price) as price')
                ->groupBy('listing_id', 'name')
                ->orderByDesc('sold')
                ->limit(5)
                ->with('listing')
                ->get(),
            'productTerm' => $term,
        ]);
    }

    /** @return array{0: string, 1: string, 2: ?string} title, total, new in the last 7 days */
    private function stat(string $title, Builder $query): array
    {
        $total = (clone $query)->count();
        $new = (clone $query)->where('created_at', '>=', now()->subDays(7))->count();

        return [$title, number_format($total), $new > 0 ? '+'.number_format($new) : null];
    }

    /** @return list<float> sales for each day, starting at $from */
    private function dailySales(CarbonInterface $from, int $days): array
    {
        $from = $from->copy()->startOfDay();
        $totals = array_fill(0, $days, 0.0);

        Order::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$from, $from->copy()->addDays($days)->subSecond()])
            ->get(['total', 'created_at'])
            ->each(function (Order $order) use (&$totals, $from, $days) {
                $index = (int) $from->diffInDays($order->created_at->copy()->startOfDay());
                if ($index >= 0 && $index < $days) {
                    $totals[$index] += (float) $order->total;
                }
            });

        return $totals;
    }

    private function niceMax(float $value): float
    {
        if ($value <= 0) {
            return 5000;
        }
        $step = 10 ** floor(log10($value));

        return ceil($value / $step) * $step;
    }
}
