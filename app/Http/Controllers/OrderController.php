<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Customers can only read and cancel their own orders. */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()
                ->withCount('items')
                ->withSum('items as items_quantity', 'quantity')
                ->with('items.listing')
                ->latest('id')
                ->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        // Ownership check: another customer's order is forbidden, not just hidden.
        abort_unless($order->user_id === $request->user()->id, 403);

        return view('orders.show', ['order' => $order->load(['items', 'histories'])]);
    }

    /** Customers may cancel only their own order, and only before it is confirmed. */
    public function cancel(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        if (! $service->changeStatus($order, 'cancelled', $request->user(), onlyFrom: 'pending')) {
            return back()->withErrors(['cancel' => 'Only pending orders can be cancelled.']);
        }

        return back()->with('status', 'Order cancelled.');
    }
}
