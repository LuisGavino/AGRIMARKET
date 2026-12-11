<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/** Public browsing of active listings (read only). */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');
        $term = $request->query('q');
        $location = $request->query('location');
        $min = $request->query('min_price');
        $max = $request->query('max_price');
        $categories = array_filter((array) $request->query('category', []), 'is_string');
        $services = array_filter((array) $request->query('service_type', []), 'is_string');
        $inStock = in_array('available', (array) $request->query('availability', []), true);

        $listings = Listing::active()
            ->when(is_string($type) && array_key_exists($type, Listing::TYPES), fn ($q) => $q->ofType($type))
            ->search(is_string($term) ? $term : null)
            ->when(is_string($location) && $location !== '', fn ($q) => $this->inLocation($q, $location))
            ->when(is_numeric($min), fn ($q) => $q->where('price', '>=', (float) $min))
            ->when(is_numeric($max), fn ($q) => $q->where('price', '<=', (float) $max))
            ->when($inStock, fn ($q) => $q->where('quantity', '>', 0))
            ->when($categories || $services, fn ($q) => $this->inCategories($q, $categories, $services))
            ->orderByDesc('is_featured')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $searching = (is_string($term) && trim($term) !== '') || is_string($type)
            || $categories || $services || $inStock || is_numeric($min) || is_numeric($max)
            || (is_string($location) && $location !== '');

        return view('pages.products', [
            'products' => $listings,
            'searching' => $searching,
            'term' => is_string($term) ? $term : '',
            'heading' => $this->heading($term, $type, $categories, $services, $searching),
        ]);
    }

    /** Page title that matches what is actually shown. */
    private function heading(mixed $term, mixed $type, array $categories, array $services, bool $searching): string
    {
        if (is_string($term) && trim($term) !== '') {
            return 'Search Results for "'.trim($term).'"';
        }
        if ($categories || $services) {
            $selected = array_values(array_unique([...$categories, ...array_map(fn ($n) => Str::slug($n), $services)]));
            if (count($selected) === 1) {
                $slug = $selected[0];
                $name = ['agriculture' => 'Agriculture', 'livestock' => 'Livestock'][$slug]
                    ?? Category::query()->where('slug', $slug)->value('name');

                return $name ? "$name Products" : 'Category Products';
            }

            return 'Category Products';
        }
        if (is_string($type) && array_key_exists($type, Listing::TYPES)) {
            return Listing::TYPES[$type]['label'];
        }

        return $searching ? 'Filtered Products' : 'All Products';
    }

    private function inLocation(Builder $query, string $location): void
    {
        $named = ['Butuan City', 'Cabadbaran', 'Bayugan', 'Surigao City'];

        if ($location === 'Other Areas') {
            $query->where(function (Builder $q) use ($named) {
                foreach ($named as $place) {
                    $q->where(fn (Builder $w) => $w->whereNull('location')->orWhere('location', 'not like', "%$place%"));
                }
            });

            return;
        }

        $query->where('location', 'like', '%'.addcslashes($location, '%_\\').'%');
    }

    /** "agriculture" and "livestock" are listing types; everything else is matched to a category. */
    private function inCategories(Builder $query, array $categories, array $services): void
    {
        $types = array_values(array_intersect_key(
            ['agriculture' => Listing::TYPE_PRODUCE, 'livestock' => Listing::TYPE_LIVESTOCK],
            array_flip($categories),
        ));
        $slugs = array_merge(
            array_diff($categories, ['agriculture', 'livestock']),
            array_map(fn ($name) => Str::slug($name), $services),
        );

        $query->where(fn (Builder $q) => $q
            ->whereIn('type', $types)
            ->orWhereHas('category', fn (Builder $c) => $c->whereIn('slug', $slugs)));
    }

    public function show(Request $request, Listing $listing): View
    {
        // Sold or inactive listings are not shown to the public.
        abort_unless($listing->status === 'active', 404);

        // Feeds the seller's reports. A tracking failure must never break the product page.
        try {
            ListingEvent::recordView($listing, $request);
        } catch (Throwable $e) {
            Log::warning('Listing view was not recorded', ['listing' => $listing->id, 'exception' => $e]);
        }

        return view('pages.product-show', ['listing' => $listing->load(['category', 'seller:id,name'])]);
    }
}
