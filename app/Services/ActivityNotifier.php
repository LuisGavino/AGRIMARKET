<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ActivityNotification;
use App\Support\Format;
use Illuminate\Support\Collection;

/** Decides who hears about what. Links are stored as paths so they survive a domain change. */
class ActivityNotifier
{
    public function orderPlaced(Order $order): void
    {
        $order->user->notify(new ActivityNotification(
            "Order #{$order->id} placed",
            'Your order for '.Format::money($order->total).' is waiting for confirmation.',
            route('orders.show', $order, false),
            'bag',
        ));

        foreach ($this->sellers($order) as [$seller, $summary]) {
            $seller->notify(new ActivityNotification(
                "New order for your listing (#{$order->id})",
                "{$order->user->name} ordered {$summary}.",
                route('messages.show', $order->user_id, false),
                'tag',
            ));
        }
    }

    public function orderStatusChanged(Order $order, User $by): void
    {
        // Nobody is told about something they just did themselves.
        if ($order->user_id !== $by->id) {
            $order->user->notify(new ActivityNotification(
                "Order #{$order->id} {$order->status}",
                "Your order is now {$order->status}.",
                route('orders.show', $order, false),
                'package',
            ));
        }

        foreach ($this->sellers($order) as [$seller, $summary]) {
            if ($seller->id !== $by->id) {
                $seller->notify(new ActivityNotification(
                    "Order #{$order->id} {$order->status}",
                    "The order for {$summary} is now {$order->status}.",
                    route('seller.listings', [], false),
                    'tag',
                ));
            }
        }
    }

    public function paymentStatusChanged(Transaction $transaction): void
    {
        $transaction->customer->notify(new ActivityNotification(
            "Payment {$transaction->status}",
            "The payment for order #{$transaction->order_id} was marked {$transaction->status}.",
            route('transactions.show', $transaction, false),
            'receipt',
        ));
    }

    /**
     * Each seller with items in the order, and a short text of what is theirs.
     *
     * @return Collection<int, array{0: User, 1: string}>
     */
    private function sellers(Order $order): Collection
    {
        return $order->items()->with('listing.seller')->get()
            ->filter(fn ($item) => $item->listing?->seller !== null)
            ->groupBy(fn ($item) => $item->listing->seller_id)
            ->values()
            ->map(fn ($items) => [
                $items->first()->listing->seller,
                $items->map(fn ($item) => "{$item->quantity} × {$item->name}")->implode(', '),
            ]);
    }
}
