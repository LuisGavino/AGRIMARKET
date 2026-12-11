<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingEvent;
use App\Models\Message;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\TransactionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo data for the class presentation: an admin, three sellers, two buyers, the 12 category
 * tiles of the home page with 1-3 seller listings each, and orders in every transaction status,
 * spread over the last two weeks so the dashboard chart and the Transactions report have
 * something to show, plus views, wishlist adds and messages for the seller reports.
 *
 * Orders go through the real OrderService / TransactionService, so stock, transactions,
 * status history and notifications are created exactly as the app would create them.
 *
 * FOR A LOCAL DEMO DATABASE ONLY. Every demo account uses the password below.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo@2026';

    public function run(OrderService $orders, TransactionService $transactions): void
    {
        if (User::where('email', 'admin@agrimarket.test')->exists()) {
            $this->command?->warn('Demo data is already loaded (admin@agrimarket.test exists). Nothing was changed.');

            return;
        }

        $admin = $this->user('AgriMarket Admin', 'admin@agrimarket.test', User::ROLE_ADMIN);
        $juan = $this->user('Juan dela Cruz', 'juan@agrimarket.test', phone: '0917 123 4567', address: 'Purok 3, Libertad, Butuan City');
        $maria = $this->user('Maria Santos', 'maria@agrimarket.test', phone: '0918 234 5678', address: 'Brgy. Poblacion, Cabadbaran');
        $pedro = $this->user('Pedro Villanueva', 'pedro@agrimarket.test', phone: '0921 567 8901', address: 'Brgy. San Isidro, Bayugan');
        $ana = $this->user('Ana Reyes', 'ana@agrimarket.test', phone: '0919 345 6789', address: 'J.C. Aquino Ave, Butuan City');
        $carlo = $this->user('Carlo Mendoza', 'carlo@agrimarket.test', phone: '0920 456 7890', address: 'Narra St, Bayugan');

        // The category tiles, created in the order they appear on the home page.
        $fruit = $this->category('produce', 'Fresh Fruit');
        $vegetables = $this->category('produce', 'Fresh Vegetables');
        $meatFish = $this->category('produce', 'Meat & Fish');
        $livestock = $this->category('livestock', 'Livestock');
        $seeds = $this->category('produce', 'Seeds');
        $poultry = $this->category('livestock', 'Poultry');
        $herbs = $this->category('produce', 'Herbs & Spices');
        $vet = $this->category('service', 'Veterinary Care');
        $equipment = $this->category('service', 'Equipment & Machinery Rental');
        $pest = $this->category('service', 'Pest & Disease Control');
        $labor = $this->category('service', 'Crop Production & Farm Labor');
        $transport = $this->category('service', 'Transportation & Hauling');

        $harvested = fn (int $days) => ['harvest_date' => now()->subDays($days)->toDateString()];
        $service = fn (string $availability) => ['service_area' => 'Agusan del Norte', 'availability' => $availability];

        // Juan: crops. Every listing below shows up under its category tile.
        $mango = $this->listing($juan, $fruit, 'produce', 'Carabao Mango', 120, 80, 'kg', 'Butuan City', 'images/categories/fresh-fruit.jpg', $harvested(3));
        $banana = $this->listing($juan, $fruit, 'produce', 'Lakatan Banana', 70, 60, 'kg', 'Butuan City', 'images/products/banana.jpg', $harvested(2));
        $this->listing($juan, $fruit, 'produce', 'Red Grapes', 180, 25, 'kg', 'Butuan City', 'images/products/grapes.jpg', $harvested(4));
        $tomato = $this->listing($juan, $vegetables, 'produce', 'Fresh Tomatoes', 60, 100, 'kg', 'Butuan City', 'images/categories/fresh-vegetables.jpg', $harvested(2));
        $this->listing($juan, $vegetables, 'produce', 'Pechay', 45, 50, 'bundle', 'Butuan City', 'images/categories/fresh-vegetables.png', $harvested(1));
        $this->listing($juan, $vegetables, 'produce', 'Eggplant', 55, 40, 'kg', 'Butuan City', 'images/categories/fresh-vegetables.jpg', $harvested(2));
        $this->listing($juan, $seeds, 'produce', 'Hybrid Corn Seeds', 650, 30, 'pack', 'Butuan City', 'images/listing-corn-seeds.jpg');
        $this->listing($juan, $seeds, 'produce', 'Watermelon Seeds', 120, 50, 'pack', 'Butuan City', 'images/products/watermelon-seeds.jpg');
        $this->listing($juan, $seeds, 'produce', 'Sunflower Seeds', 95, 40, 'pack', 'Butuan City', 'images/products/sunflower.jpg');
        $this->listing($juan, $herbs, 'produce', 'Lemongrass (Tanglad)', 30, 60, 'bundle', 'Butuan City', 'images/categories/herbs-spices.png', $harvested(1));
        $this->listing($juan, $herbs, 'produce', 'Native Ginger (Luya)', 110, 35, 'kg', 'Butuan City', 'images/categories/herbs-spices.png', $harvested(5));

        // Maria: animals and meat.
        $this->listing($maria, $meatFish, 'produce', 'Fresh Tilapia', 160, 40, 'kg', 'Cabadbaran', 'images/categories/meat-fish.jpg', $harvested(0));
        $this->listing($maria, $meatFish, 'produce', 'Pork Liempo', 340, 30, 'kg', 'Cabadbaran', 'images/categories/meat-fish.png', $harvested(1));
        $goat = $this->listing($maria, $livestock, 'livestock', 'Anglo-Nubian Goat', 8500, 6, null, 'Cabadbaran', 'images/products/goat.jpg', ['weight' => 35, 'purpose' => 'Breeding']);
        $this->listing($maria, $livestock, 'livestock', 'Native Pig', 6500, 8, null, 'Cabadbaran', 'images/products/pigs.jpg', ['weight' => 60, 'purpose' => 'Meat']);
        $this->listing($maria, $livestock, 'livestock', 'Brahman Cattle', 45000, 3, null, 'Cabadbaran', 'images/products/cows.jpg', ['weight' => 300, 'purpose' => 'Breeding']);
        $chicken = $this->listing($maria, $poultry, 'livestock', 'Native Chicken', 350, 40, null, 'Cabadbaran', 'images/products/chicken.jpg', ['weight' => 1.5, 'purpose' => 'Meat']);
        $this->listing($maria, $poultry, 'livestock', 'Mallard Ducks', 420, 20, null, 'Cabadbaran', 'images/products/ducks.jpg', ['weight' => 1.8, 'purpose' => 'Eggs']);

        // Pedro: farm services.
        $this->listing($pedro, $vet, 'service', 'Farm Animal Check-up & Vaccination', 500, 15, null, 'Bayugan', 'images/products/veterinary.jpg', $service('Mon–Sat, 8am–5pm'));
        $tractor = $this->listing($pedro, $equipment, 'service', 'Hand Tractor Rental (per day)', 1800, 10, null, 'Bayugan', 'images/products/tractor-rental.jpg', $service('Mon–Sat'));
        $this->listing($pedro, $pest, 'service', 'Rice Field Pest Spraying (per hectare)', 1200, 12, null, 'Bayugan', 'images/products/pest-control.jpg', $service('By appointment'));
        $this->listing($pedro, $labor, 'service', 'Rice Planting Crew (per hectare)', 3500, 8, null, 'Bayugan', 'images/products/crop-planting.jpg', $service('Planting season'));
        $this->listing($pedro, $labor, 'service', 'Harvesting Crew (per hectare)', 4000, 8, null, 'Bayugan', 'images/products/harvesting.jpg', $service('Harvest season'));
        $this->listing($pedro, $transport, 'service', 'Farm-to-Market Truck Hauling', 2500, 10, null, 'Bayugan', 'images/products/transport.jpg', $service('Daily'));

        // [buyer, items [listing, qty], payment, days ago, what happens next]
        $script = [
            [$ana, [[$mango, 5], [$tomato, 3]], 'cod', 12, 'delivered'],
            [$carlo, [[$chicken, 4]], 'gcash', 10, 'paid-delivered'],
            [$ana, [[$goat, 1]], 'gcash', 8, 'paid-delivered'],
            [$carlo, [[$tractor, 2]], 'cod', 7, 'cancelled'],
            [$carlo, [[$mango, 10]], 'cod', 5, 'delivered'],
            [$ana, [[$chicken, 2]], 'gcash', 4, 'failed'],
            [$carlo, [[$banana, 2], [$tomato, 5]], 'cod', 3, 'shipped'],
            [$ana, [[$banana, 1]], 'gcash', 1, 'pending'],    // live demo: mark paid with a GCash ref
            [$carlo, [[$chicken, 3]], 'cod', 0, 'pending'],   // live demo: confirm → ship → deliver
        ];

        foreach ($script as $i => [$buyer, $items, $payment, $daysAgo, $outcome]) {
            $order = $this->placeOrder($orders, $buyer, $items, $payment);
            $this->advance($orders, $transactions, $order, $outcome, $admin, $i);
            $this->backdate($order, now()->subDays($daysAgo)->setTime(9 + $i % 8, 15 * ($i % 4)));
        }

        $this->engagement([$ana, $carlo], [$juan, $maria, $pedro]);

        $this->command?->info('Demo data loaded. Every demo account uses the password '.self::PASSWORD);
        $this->command?->table(['Role', 'Email'], [
            ['Admin', $admin->email], ['Seller (crops)', $juan->email], ['Seller (animals, meat)', $maria->email],
            ['Seller (services)', $pedro->email], ['Buyer', $ana->email], ['Buyer', $carlo->email],
        ]);
    }

    /**
     * Product views, wishlist adds and buyer messages over the last two weeks, so the seller
     * reports show engagement and a purchase conversion rate. Fixed seed: the same demo every time.
     */
    private function engagement(array $buyers, array $sellers): void
    {
        mt_srand(2026);
        $popular = ['Carabao Mango' => 5, 'Native Chicken' => 4, 'Lakatan Banana' => 3, 'Fresh Tomatoes' => 3, 'Anglo-Nubian Goat' => 2];
        $rows = [];

        foreach (Listing::all() as $listing) {
            $weight = $popular[$listing->name] ?? 1;
            for ($day = 13; $day >= 0; $day--) {
                for ($n = mt_rand(0, 2 * $weight); $n > 0; $n--) {
                    $at = now()->subDays($day)->setTime(mt_rand(6, 21), mt_rand(0, 59))->min(now());
                    $rows[] = ['listing_id' => $listing->id, 'user_id' => null, 'type' => ListingEvent::TYPE_VIEW, 'visitor' => hash('sha256', "demo-$listing->id-$day-$n"), 'created_at' => $at];
                }
                if (mt_rand(1, 6) <= $weight) {
                    $at = now()->subDays($day)->setTime(mt_rand(6, 21), mt_rand(0, 59))->min(now());
                    $rows[] = ['listing_id' => $listing->id, 'user_id' => $buyers[mt_rand(0, 1)]->id, 'type' => ListingEvent::TYPE_WISHLIST, 'visitor' => null, 'created_at' => $at];
                }
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('listing_events')->insert($chunk);
        }

        foreach (['Carabao Mango' => 'Is this still fresh and available?', 'Native Chicken' => 'Can you deliver on Saturday?', 'Anglo-Nubian Goat' => 'Is the price negotiable?', 'Lakatan Banana' => 'Can I get 20 kg next week?'] as $name => $body) {
            $listing = Listing::where('name', $name)->first();
            $message = Message::create(['sender_id' => $buyers[mt_rand(0, 1)]->id, 'recipient_id' => $listing->seller_id, 'listing_id' => $listing->id, 'body' => $body]);
            $at = now()->subDays(mt_rand(0, 6))->subHours(mt_rand(0, 5));
            DB::table('messages')->where('id', $message->id)->update(['created_at' => $at, 'updated_at' => $at]);
        }
    }

    private function user(string $name, string $email, string $role = User::ROLE_CUSTOMER, ?string $phone = null, ?string $address = null): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => self::PASSWORD]);
        $user->forceFill([
            'role' => $role,
            'phone' => $phone,
            'address' => $address,
            'country' => 'Philippines',
            'email_verified_at' => now(),
            'created_at' => now()->subDays(14),
        ])->save();

        return $user;
    }

    private function category(string $type, string $name): Category
    {
        return Category::firstOrCreate(['type' => $type, 'name' => $name], ['slug' => Str::slug($name)]);
    }

    private function listing(User $seller, Category $category, string $type, string $name, float $price, int $qty, ?string $unit, string $location, string $image, array $extra = []): Listing
    {
        $listing = new Listing(array_merge([
            'category_id' => $category->id,
            'type' => $type,
            'name' => $name,
            'description' => "$name from {$seller->name}, {$location}.",
            'price' => $price,
            'quantity' => $qty,
            'unit' => $unit,
            'location' => $location,
            'image_path' => $image,
            'status' => 'active',
        ], $extra));
        $listing->seller_id = $seller->id;
        $listing->save();

        return $listing;
    }

    /** Fill the buyer's wishlist (the cart) and check out, like the checkout page does. */
    private function placeOrder(OrderService $orders, User $buyer, array $items, string $payment): Order
    {
        foreach ($items as [$listing, $qty]) {
            $buyer->wishlistItems()->updateOrCreate(['listing_id' => $listing->id], ['quantity' => $qty]);
        }

        return $orders->place($buyer, [
            'shipping_name' => $buyer->name,
            'shipping_address' => $buyer->address,
            'shipping_phone' => $buyer->phone,
            'buyer_note' => null,
            'wants_receipt' => true,
            'payment_method' => $payment,
        ]);
    }

    private function advance(OrderService $orders, TransactionService $transactions, Order $order, string $outcome, User $admin, int $i): void
    {
        $paid = fn () => $transactions->changeStatus($order->transaction()->first(), 'completed', $admin, sprintf('GC%010d', 4123500000 + $i * 7919));
        $move = fn (string ...$steps) => array_map(fn ($s) => $orders->changeStatus($order, $s, $admin), $steps);

        match ($outcome) {
            'delivered' => $move('confirmed', 'shipped', 'delivered'),        // COD: paid on delivery
            'paid-delivered' => [$paid(), $move('confirmed', 'shipped', 'delivered')],
            'shipped' => $move('confirmed', 'shipped'),
            'cancelled' => $move('cancelled'),                                 // stock goes back
            'failed' => $transactions->changeStatus($order->transaction()->first(), 'failed', $admin),
            default => null,
        };
    }

    /** Move the order and everything created with it to $at, so reports show a spread of dates. */
    private function backdate(Order $order, Carbon $at): void
    {
        $at = $at->min(now());

        DB::table('orders')->where('id', $order->id)->update(['created_at' => $at, 'updated_at' => $at->copy()->addHours(2)->min(now())]);
        DB::table('order_items')->where('order_id', $order->id)->update(['created_at' => $at, 'updated_at' => $at]);
        DB::table('stock_movements')->where('order_id', $order->id)->update(['created_at' => $at, 'updated_at' => $at]);

        $step = 0;
        foreach (DB::table('order_status_histories')->where('order_id', $order->id)->orderBy('id')->pluck('id') as $id) {
            $time = $at->copy()->addHours(6 * $step++)->min(now());
            DB::table('order_status_histories')->where('id', $id)->update(['created_at' => $time, 'updated_at' => $time]);
        }

        $transaction = DB::table('transactions')->where('order_id', $order->id)->first();
        if ($transaction) {
            DB::table('transactions')->where('id', $transaction->id)->update([
                'transaction_number' => 'TXN-'.$at->format('Ymd').'-'.Str::after(Str::after($transaction->transaction_number, 'TXN-'), '-'),
                'created_at' => $at,
                'updated_at' => $at->copy()->addHours(6 * max(0, $step - 1))->min(now()),
                'paid_at' => $transaction->paid_at ? $at->copy()->addHours(6 * max(0, $step - 1))->min(now()) : null,
            ]);
        }
    }
}
