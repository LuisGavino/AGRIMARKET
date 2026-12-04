<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()->wishlistItems()->with('listing')->oldest('id')->get();

        $subtotal = $items->sum(fn ($i) => (float) $i->listing->price * $i->quantity);
        $shipping = $items->isEmpty() ? 0 : config('agrimarket.shipping_fee');

        return view('app.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'total' => $subtotal + $shipping,
            'user' => $request->user(),
            // One token per checkout page view; a second submit with the same token cannot place another order.
            'checkoutToken' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 \-]{6,}$/'],
            'message' => ['nullable', 'string', 'max:500'],
            'receipt' => ['sometimes', 'boolean'],
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'expected_total' => ['nullable', 'string'],
            'checkout_token' => ['nullable', 'uuid'],
        ]);

        // Duplicate-submission guard (double click, resubmitted form). The order itself is also placed
        // inside a database transaction that empties the Wishlist / Cart, so a repeat finds nothing to buy.
        $lockKey = isset($data['checkout_token']) ? 'checkout:'.$request->user()->id.':'.$data['checkout_token'] : null;
        if ($lockKey !== null && ! Cache::add($lockKey, 'processing', now()->addMinutes(30))) {
            $existing = Cache::get($lockKey);

            return is_numeric($existing)
                ? redirect()->route('orders.show', (int) $existing)->with('status', 'This order has already been placed.')
                : redirect()->route('orders.index')->with('status', 'Your order is already being processed.');
        }

        try {
            $order = $orders->place($request->user(), [
                'shipping_name' => $data['full_name'],
                'shipping_address' => $data['address'],
                'shipping_phone' => $data['phone'],
                'buyer_note' => $data['message'] ?? null,
                'wants_receipt' => $request->boolean('receipt'),
                'payment_method' => $data['payment_method'],
            ], $data['expected_total'] ?? null);
        } catch (ValidationException $e) {
            if ($lockKey !== null) {
                Cache::forget($lockKey); // let the customer correct the problem and try again
            }
            throw $e;
        } catch (Throwable $e) {
            if ($lockKey !== null) {
                Cache::forget($lockKey);
            }
            Log::error('Checkout failed', ['exception' => $e]);

            return back()->withInput()->withErrors(['checkout' => 'Your order could not be placed. Please try again.']);
        }

        if ($lockKey !== null) {
            Cache::put($lockKey, $order->id, now()->addMinutes(30));
        }

        return redirect()->route('orders.show', $order)
            ->with('status', 'Order placed. No online payment has been collected.');
    }
}
