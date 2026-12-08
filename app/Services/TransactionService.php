<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Keeps every transaction in step with its order. Always called inside a DB transaction.
 * Lock order is order first, then transaction, so concurrent changes cannot deadlock.
 */
class TransactionService
{
    public function __construct(private ActivityNotifier $notifier) {}

    /** Create the transaction for a placed order. Safe to call twice: one order, one transaction. */
    public function recordForOrder(Order $order): Transaction
    {
        if ($existing = Transaction::where('order_id', $order->id)->first()) {
            return $existing;
        }

        $fee = (float) $order->shipping_fee;

        try {
            $transaction = new Transaction([
                'transaction_number' => $this->newNumber(),
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'payment_method' => $order->payment_method,
                'status' => 'pending',
                'subtotal' => max(0, (float) $order->total - $fee),
                'additional_charges' => $fee,
                'total' => $order->total,
            ]);
            $transaction->save();
        } catch (UniqueConstraintViolationException) {
            // A parallel request created it first; use that one.
            return Transaction::where('order_id', $order->id)->firstOrFail();
        }

        return $transaction;
    }

    /**
     * Can the order move to $to given its payment? Paid orders cannot be cancelled (there is
     * no refund feature), and an order whose payment failed cannot be fulfilled.
     */
    public function orderMayMoveTo(Order $order, string $to): bool
    {
        $transaction = Transaction::where('order_id', $order->id)->lockForUpdate()->first();

        if (! $transaction) {
            return true;
        }

        return match ($to) {
            'cancelled' => $transaction->status !== 'completed',
            'confirmed', 'shipped', 'delivered' => $transaction->status !== 'failed',
            default => true,
        };
    }

    /** Apply an order's new status to its transaction: delivered is paid, cancelled is cancelled. */
    public function followOrder(Order $order, string $to, User $by): void
    {
        $transaction = Transaction::where('order_id', $order->id)->lockForUpdate()->first();

        if (! $transaction) {
            return;
        }

        if ($to === 'delivered' && $transaction->status === 'pending') {
            $this->apply($transaction, 'completed', $by);
        } elseif ($to === 'cancelled' && $transaction->canMoveTo('cancelled')) {
            $this->apply($transaction, 'cancelled', $by);
        }
    }

    /**
     * Administrator marks a payment completed or failed. (Cancelling goes through the order,
     * see OrderService, so stock is returned too.) Returns false when not allowed.
     *
     * @throws ValidationException when a GCash payment is completed without a reference
     */
    public function changeStatus(Transaction $transaction, string $to, User $by, ?string $reference = null): bool
    {
        return DB::transaction(function () use ($transaction, $to, $by, $reference) {
            $order = Order::whereKey($transaction->order_id)->lockForUpdate()->firstOrFail();
            $fresh = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if (! $fresh->canMoveTo($to) || $to === 'cancelled') {
                return false;
            }

            if ($to === 'completed') {
                if ($order->status === 'cancelled') {
                    return false;
                }
                $reference = $reference !== null && trim($reference) !== '' ? trim($reference) : $fresh->payment_reference;
                if ($fresh->payment_method === 'gcash' && ! $reference) {
                    throw ValidationException::withMessages(['payment_reference' => 'Enter the GCash reference number to mark this payment completed.']);
                }
                $fresh->payment_reference = $reference;
            }

            // A payment can only fail while the goods have not left yet.
            if ($to === 'failed' && ! in_array($order->status, ['pending', 'confirmed'], true)) {
                return false;
            }

            $this->apply($fresh, $to, $by);
            $this->notifier->paymentStatusChanged($fresh);

            return true;
        });
    }

    private function apply(Transaction $transaction, string $to, User $by): void
    {
        $transaction->status = $to;
        $transaction->status_changed_by = $by->id;
        $transaction->paid_at = $to === 'completed' ? now() : $transaction->paid_at;
        $transaction->save();
    }

    private function newNumber(): string
    {
        do {
            $number = 'TXN-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Transaction::where('transaction_number', $number)->exists());

        return $number;
    }
}
