<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Transaction;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_transactions_in_every_status_and_is_safe_to_rerun(): void
    {
        $this->seed(DemoSeeder::class);

        // The seller reports need views, wishlist adds and messages to show engagement.
        $this->assertGreaterThan(0, \App\Models\ListingEvent::where('type', 'view')->count());
        $this->assertGreaterThan(0, \App\Models\ListingEvent::where('type', 'wishlist')->count());
        $this->assertSame(4, \App\Models\Message::count());

        $this->assertSame([
            'Fresh Fruit', 'Fresh Vegetables', 'Meat & Fish', 'Livestock', 'Seeds', 'Poultry', 'Herbs & Spices',
            'Veterinary Care', 'Equipment & Machinery Rental', 'Pest & Disease Control',
            'Crop Production & Farm Labor', 'Transportation & Hauling',
        ], Category::orderBy('id')->pluck('name')->all());
        $this->assertSame(0, Category::doesntHave('listings')->count());

        $this->assertSame(9, Order::count());
        $this->assertSame(
            ['cancelled' => 1, 'completed' => 4, 'failed' => 1, 'pending' => 3],
            Transaction::query()->selectRaw('status, count(*) as c')->groupBy('status')->orderBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c)->all(),
        );
        $this->assertSame(0, Transaction::where('payment_method', 'gcash')->where('status', 'completed')->whereNull('payment_reference')->count());

        $this->seed(DemoSeeder::class);
        $this->assertSame(9, Order::count());
    }

    public function test_home_page_shows_the_category_tiles_in_order_and_each_tile_finds_its_listings(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(\App\Models\User::where('email', 'ana@agrimarket.test')->first());

        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['Fresh Fruit', 'Fresh Vegetables', 'Meat &amp; Fish', 'Livestock', 'Seeds', 'Poultry', 'Herbs &amp; Spices'], false)
            ->assertSeeInOrder(['Veterinary Care', 'Equipment &amp; Machinery Rental', 'Pest &amp; Disease Control', 'Crop Production &amp; Farm Labor', 'Transportation &amp; Hauling'], false);

        $this->get(route('products', ['category' => ['poultry']]))->assertOk()->assertSee('Mallard Ducks')->assertDontSee('Brahman Cattle');
        $this->get(route('products', ['category' => ['transportation-hauling']]))->assertOk()->assertSee('Farm-to-Market Truck Hauling');
    }
}
