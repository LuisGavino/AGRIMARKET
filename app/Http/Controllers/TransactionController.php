<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Customers can only read their own transactions and print their receipts. */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        return view('transactions.index', [
            'transactions' => $request->user()->transactions()->with('order.items')->latest('id')->paginate(10),
        ]);
    }

    public function show(Transaction $transaction): View
    {
        // Another customer's transaction is forbidden, not just hidden.
        Gate::authorize('view', $transaction);

        return view('transactions.show', ['transaction' => $transaction->load(['customer', 'order.items'])]);
    }
}
