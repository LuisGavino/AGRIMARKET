<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTransactionStatusRequest;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\OrderService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Administrators monitor transactions and move their payment status. Transactions are created
 * by the checkout, never here, and they are never deleted.
 */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Transaction::STATUSES)],
            'payment_method' => ['nullable', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'sort' => ['nullable', Rule::in(['date', 'amount'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $q = trim($filters['q'] ?? '');
        $column = ($filters['sort'] ?? 'date') === 'amount' ? 'total' : 'created_at';
        $dir = $filters['dir'] ?? 'desc';

        $transactions = Transaction::query()
            ->with(['customer', 'order.items'])
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('transaction_number', 'like', "%{$q}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            }))
            ->when($filters['status'] ?? null, fn ($query, $v) => $query->where('status', $v))
            ->when($filters['payment_method'] ?? null, fn ($query, $v) => $query->where('payment_method', $v))
            ->when($filters['from'] ?? null, fn ($query, $v) => $query->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($query, $v) => $query->whereDate('created_at', '<=', $v))
            ->orderBy($column, $dir)
            ->orderBy('id', $dir)
            ->paginate(10)
            ->withQueryString();

        // Summary cards always cover every transaction, whatever the filters are.
        $totals = Transaction::query()
            ->selectRaw('status, count(*) as cnt, sum(total) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return view('admin.transactions.index', [
            'transactions' => $transactions,
            'filters' => ['q' => $q, 'status' => $filters['status'] ?? '', 'payment_method' => $filters['payment_method'] ?? '',
                'from' => $filters['from'] ?? '', 'to' => $filters['to'] ?? '', 'sort' => $filters['sort'] ?? 'date', 'dir' => $dir],
            'stats' => [
                'total' => (int) $totals->sum('cnt'),
                'revenue' => (float) ($totals->get('completed')?->amount ?? 0),
                'completed' => (int) ($totals->get('completed')?->cnt ?? 0),
                'pending' => (int) ($totals->get('pending')?->cnt ?? 0),
                'cancelled' => (int) ($totals->get('cancelled')?->cnt ?? 0),
            ],
        ]);
    }

    public function show(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        return view('admin.transactions.show', [
            'transaction' => $transaction->load(['customer', 'statusChangedBy', 'order.items', 'order.histories.changedBy']),
        ]);
    }

    public function updateStatus(UpdateTransactionStatusRequest $request, Transaction $transaction, TransactionService $transactions, OrderService $orders): RedirectResponse
    {
        $to = $request->validated('status');

        try {
            // Cancelling cancels the order (and returns its stock), which cancels the transaction.
            $done = $to === 'cancelled'
                ? $orders->changeStatus($transaction->order, 'cancelled', $request->user())
                : $transactions->changeStatus($transaction, $to, $request->user(), $request->validated('payment_reference'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Transaction status update failed', ['exception' => $e]);

            return back()->withErrors(['status' => 'The status could not be updated.']);
        }

        if (! $done) {
            return back()->withErrors(['status' => 'That status change is not allowed for this transaction and its order.']);
        }

        return redirect()->route('admin.transactions.show', $transaction)->with('status', 'Transaction status updated.');
    }
}
