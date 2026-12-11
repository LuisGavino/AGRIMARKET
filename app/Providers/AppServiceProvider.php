<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Listing;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Matches the rules listed on the Security settings pages.
        Password::defaults(fn () => Password::min(8)->mixedCase()->symbols());

        // Category tiles come from the real categories, so each tile links to the slug that
        // seller listings are actually saved under.
        View::composer(['app._home-content', 'pages.products'], function ($view) {
            $categories = Category::query()->orderBy('id')->get(); // oldest first: new categories go last

            $view->with([
                'productCategories' => $categories->where('type', '!=', Listing::TYPE_SERVICE)->values(),
                'serviceCategories' => $categories->where('type', Listing::TYPE_SERVICE)->values(),
            ]);
        });
    }
}
