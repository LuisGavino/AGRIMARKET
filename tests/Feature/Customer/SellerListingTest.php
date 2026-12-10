<?php

namespace Tests\Feature\Customer;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerListingTest extends TestCase
{
    use RefreshDatabase;

    private function listingFor(User $user, array $attributes = []): Listing
    {
        $listing = Listing::factory()->create($attributes);
        $listing->forceFill(['seller_id' => $user->id])->save();

        return $listing;
    }

    public function test_seller_edits_replaces_photo_and_deletes_own_listing(): void
    {
        Storage::fake('public');
        $me = $this->makeCustomer();
        Storage::disk('public')->put('listings/old.jpg', 'x');
        $listing = $this->listingFor($me, ['name' => 'Old Name', 'image_path' => 'listings/old.jpg', 'quantity' => 5]);
        $this->actingAs($me);

        $this->get(route('seller.edit', $listing))->assertOk()->assertSee('Old Name')->assertSee('Update Product');
        $this->put(route('seller.update', $listing), [
            'name' => 'New Name', 'price' => '12.50', 'quantity' => 8, 'unit' => 'sack',
            'photos' => [UploadedFile::fake()->image('new.png')],
            'is_featured' => 1, 'type' => 'livestock', 'seller_id' => 999,
        ])->assertRedirect(route('seller.listings'));

        $listing->refresh();
        $this->assertSame(['New Name', 'produce', $me->id, false], [$listing->name, $listing->type, $listing->seller_id, $listing->is_featured]);
        Storage::disk('public')->assertMissing('listings/old.jpg');
        Storage::disk('public')->assertExists($listing->image_path);
        $this->assertDatabaseHas('stock_movements', ['listing_id' => $listing->id, 'change' => 3, 'quantity_after' => 8]);

        $this->put(route('seller.update', $listing), ['name' => '', 'price' => -1, 'quantity' => 'a'])->assertSessionHasErrors(['name', 'price', 'quantity']);

        $path = $listing->image_path;
        $this->delete(route('seller.destroy', $listing))->assertRedirect(route('seller.listings'));
        $this->assertModelMissing($listing);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_seller_cannot_touch_another_sellers_listing(): void
    {
        $listing = $this->listingFor($this->makeCustomer(), ['status' => 'sold']);
        $this->actingAs($this->makeCustomer());

        $this->get(route('seller.edit', $listing))->assertForbidden();
        $this->put(route('seller.update', $listing), ['name' => 'x', 'price' => 1, 'quantity' => 1])->assertForbidden();
        $this->patch(route('seller.relist', $listing))->assertForbidden();
        $this->delete(route('seller.destroy', $listing))->assertForbidden();
        $this->assertModelExists($listing);
    }

    public function test_relist_works_for_sold_but_not_for_inactive_listings(): void
    {
        $me = $this->makeCustomer();
        $sold = $this->listingFor($me, ['status' => 'sold']);
        $inactive = $this->listingFor($me, ['status' => 'inactive']);
        $this->actingAs($me);

        $this->patch(route('seller.relist', $sold))->assertRedirect();
        $this->assertSame('active', $sold->fresh()->status);
        $this->patch(route('seller.relist', $inactive))->assertForbidden();
        $this->patch(route('seller.sold', $inactive))->assertForbidden();
        $this->assertSame('inactive', $inactive->fresh()->status);
    }

    public function test_search_filters(): void
    {
        Listing::factory()->create(['name' => 'Cheap Surigao', 'price' => 10, 'location' => 'Surigao City']);
        Listing::factory()->livestock()->create(['name' => 'Dear Butuan', 'price' => 900, 'location' => 'Butuan City']);

        $this->get('/products?location=Surigao+City')->assertSee('Cheap Surigao')->assertDontSee('Dear Butuan');
        $this->get('/products?min_price=100')->assertSee('Dear Butuan')->assertDontSee('Cheap Surigao');
        $this->get('/products?max_price=100')->assertSee('Cheap Surigao')->assertDontSee('Dear Butuan');
        $this->get('/products?category[]=livestock')->assertSee('Dear Butuan')->assertDontSee('Cheap Surigao');
        $this->get('/products?location=Other+Areas')->assertDontSee('Cheap Surigao')->assertDontSee('Dear Butuan');
        $this->get('/products?q[]=x&location[]=y&min_price[]=1')->assertOk();
    }

    public function test_new_listing_appears_under_its_category_tile(): void
    {
        $category = Category::factory()->create(['type' => 'produce', 'name' => 'Fruits & Vegetables', 'slug' => 'fruits-vegetables']);
        $me = $this->makeCustomer();
        $this->actingAs($me);

        $this->post(route('seller.store', 'produce'), [
            'name' => 'Fresh Mango', 'category_id' => $category->id, 'price' => 50, 'quantity' => 10,
        ])->assertRedirect(route('seller.listings'));

        // The tile on the home page links to the category the listing was saved under...
        $href = route('products', ['category' => ['fruits-vegetables']]);
        $this->get(route('home'))->assertOk()->assertSee('Fruits &amp; Vegetables', false)->assertSee(e($href), false);

        // ...and following that link shows the new listing.
        $this->get($href)->assertOk()->assertSee('Fresh Mango');
    }
}
