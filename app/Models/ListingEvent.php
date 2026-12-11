<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

/**
 * One buyer interaction with a listing: a product page view or a wishlist / cart addition.
 * Recorded only; never edited. Sellers see counts, never who viewed or saved a listing.
 */
#[Fillable(['listing_id', 'user_id', 'type', 'visitor'])]
class ListingEvent extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_VIEW = 'view';

    /** The wishlist is also the cart, so one event covers both. */
    public const TYPE_WISHLIST = 'wishlist';

    /** Repeat views by the same visitor within this many minutes count once. */
    public const VIEW_WINDOW_MINUTES = 30;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * Count a product page view. Skips the seller viewing their own listing, obvious bots,
     * and repeat views by the same visitor within the view window.
     */
    public static function recordView(Listing $listing, Request $request): void
    {
        $user = $request->user();

        if ($user && $user->id === $listing->seller_id) {
            return;
        }
        if (preg_match('/bot|crawl|spider|slurp|preview|monitor/i', (string) $request->userAgent())) {
            return;
        }

        $visitor = hash('sha256', $user ? 'user:'.$user->id : 'session:'.$request->session()->getId());

        $seenRecently = static::query()
            ->where('listing_id', $listing->id)
            ->where('type', self::TYPE_VIEW)
            ->where('visitor', $visitor)
            ->where('created_at', '>=', now()->subMinutes(self::VIEW_WINDOW_MINUTES))
            ->exists();

        if (! $seenRecently) {
            static::create([
                'listing_id' => $listing->id,
                'user_id' => $user?->id,
                'type' => self::TYPE_VIEW,
                'visitor' => $visitor,
            ]);
        }
    }

    public static function recordWishlist(Listing $listing, User $user): void
    {
        static::create(['listing_id' => $listing->id, 'user_id' => $user->id, 'type' => self::TYPE_WISHLIST]);
    }
}
