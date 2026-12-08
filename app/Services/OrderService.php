<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Every change that touches both orders and stock lives here, inside one transaction. */
class OrderService
{
    public function __construct(private TransactionService $transactions, private ActivityNotifier $notifier) {}

    /**
     * Turn the user's wishlist into an order and take the stock.
     *
     * @param  array<string, mixed>  $details  validated checkout fields
     */
    public function place(User $user, array $details, ?string $expectedTotal = null): Order
    {
        return DB::transaction(function () use ($user, $details, $expectedTotal) {
            // Sorted so two checkouts always lock listings in the same order.
            $items = $user->wishlistItems()->orderBy('listing_id')->lockForUpdate()->get();

            if ($items->isEmpty()) {
                $this->fail('Your wishlist is empty.');
            }

            $listings = Listing::whereIn('id', $items->pluck('listing_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $subtotal = 0;

            foreach ($items as $item) {
                $listing = $listings->get($item->listing_id);

                if (! $listing || $listing->status !== 'active') {
                    $this->fail('An item in your list is no longer available. Remove it and try again.');
                }
                if ($listing->seller_id === $user->id) {
                    $this->fail("You cannot order your own listing ({$listing->name}).");
                }
                if ($item->quantity > $listing->quantity) {
                    $this->fail("Only {$listing->quantity} of {$listing->name} left in stock.");
                }

                // Work in centavos so the total has no floating point drift.
                $subtotal += (int) round((float) $listing->price * 100) * $item->quantity;
            }

            $fee = (int) round(config('agrimarket.shipping_fee') * 100);
            $total = number_format(($subtotal + $fee) / 100, 2, '.', '');

            if ($expectedTotal !== null && $expectedTotal !== $total) {
                $this->fail('Prices changed while you were checking out. Please review the new total.');
            }

            $order = new Order(['user_id' => $user->id, 'status' => 'pending', 'total' => $total]);
            $order->forceFill($details + ['shipping_fee' => $fee / 100, 'stock_deducted' => true])->save();

            foreach ($items as $item) {
                $listing = $listings->get($item->listing_id);

                $order->items()->create([
                    'listing_id' => $listing->id,
                    'name' => $listing->name,
                    'unit_price' => $listing->price,
                    'quantity' => $item->quantity,
                ]);

                $listing->stockReason = 'order placed';
                $listing->stockOrderId = $order->id;
                $listing->quantity -= $item->quantity;
                $listing->save();

                $item->delete();
            }

            $order->histories()->create(['from_status' => null, 'to_status' => 'pending', 'changed_by' => $user->id]);

            // Same database transaction as the order: either both exist or neither does.
            $this->transactions->recordForOrder($order);
            $this->notifier->orderPlaced($order);

            return $order;
        });
    }

    /**
     * Move an order to another status. Returns false when the change is not allowed.
     * Cancelling puts the ordered quantities back into stock, once.
     */
    public function changeStatus(Order $order, string $to, User $by, ?string $onlyFrom = null): bool
    {
        return DB::transaction(function () use ($order, $to, $by, $onlyFrom) {
            // Re-read under lock so two people cannot apply conflicting changes.
            $fresh = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $fresh->canMoveTo($to) || ($onlyFrom !== null && $fresh->status !== $onlyFrom)) {
                return false;
            }

            // Paid orders cannot be cancelled and failed payments cannot be fulfilled.
            if (! $this->transactions->orderMayMoveTo($fresh, $to)) {
                return false;
            }

            $from = $fresh->status;
            $fresh->status = $to;

            if ($to === 'cancelled' && $fresh->stock_deducted) {
                $this->restock($fresh);
                $fresh->stock_deducted = false;
            }

            $fresh->save();
            $fresh->histories()->create(['from_status' => $from, 'to_status' => $to, 'changed_by' => $by->id]);
            $this->transactions->followOrder($fresh, $to, $by);
            $this->notifier->orderStatusChanged($fresh, $by);

            return true;
        });
    }

    private function restock(Order $order): void
    {
        foreach ($order->items()->orderBy('listing_id')->get() as $item) {
            // The listing may have been deleted since the order was placed.
            $listing = $item->listing_id ? Listing::whereKey($item->listing_id)->lockForUpdate()->first() : null;

            if ($listing) {
                $listing->stockReason = 'order cancelled';
                $listing->stockOrderId = $order->id;
                $listing->quantity += $item->quantity;
                $listing->save();
            }
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['checkout' => $message]);
    }
}
