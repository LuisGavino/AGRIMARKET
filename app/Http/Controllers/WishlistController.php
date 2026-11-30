<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\WishlistItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A customer's own wishlist, which is also what they check out. */
class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()->wishlistItems()->with('listing')->oldest('id')->get();
        $subtotal = $items->sum(fn (WishlistItem $i) => (float) $i->listing->price * $i->quantity);

        return view('app.wishlist', [
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => $items->isEmpty() ? 0 : config('agrimarket.shipping_fee'),
        ]);
    }

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->status === 'active', 404);

        if ($listing->seller_id === $request->user()->id) {
            return back()->withErrors(['wishlist' => 'You cannot add your own listing.']);
        }
        if ($listing->quantity < 1) {
            return back()->withErrors(['wishlist' => "{$listing->name} is out of stock."]);
        }

        $item = $request->user()->wishlistItems()->firstOrNew(['listing_id' => $listing->id], ['quantity' => 0]);
        $item->quantity = min($item->quantity + 1, $listing->quantity);
        $item->save();

        // The bag button goes straight to the list; the heart button stays on the page.
        $response = $request->boolean('go') ? redirect()->route('wishlist') : back();

        return $response->with('status', "{$listing->name} added to your wishlist.");
    }

    public function update(Request $request, WishlistItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $stock = max(1, $item->listing->quantity);
        $data = $request->validate(
            ['quantity' => ['required', 'integer', 'min:1', "max:$stock"]],
            ['quantity.max' => "Only $stock left in stock."],
        );

        $item->update($data);

        return back()->with('status', 'Quantity updated.');
    }

    public function destroy(Request $request, WishlistItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 403);

        $item->delete();

        return back()->with('status', 'Item removed.');
    }
}
