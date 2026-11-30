<?php

namespace Tests\Feature\Customer;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_and_contact_are_saved_without_changing_the_role(): void
    {
        $me = $this->makeCustomer();
        $this->actingAs($me);

        $this->put(route('settings.profile'), ['first_name' => 'Antonio Luis', 'last_name' => 'Gavino', 'email' => 'A@Example.com', 'birthday' => '2005-12-30', 'role' => 'admin'])
            ->assertSessionHasNoErrors();
        $this->put(route('settings.contact'), ['phone' => '+639763148428', 'country' => 'Philippines', 'address' => 'San Juan'])->assertSessionHasNoErrors();

        $me->refresh();
        $this->assertSame(['Antonio Luis Gavino', 'a@example.com', 'customer', '+639763148428'], [$me->name, $me->email, $me->role, $me->phone]);
        $this->get(route('settings.account'))->assertOk()->assertSee('value="Gavino"', false)->assertSee('2005-12-30');
    }

    public function test_profile_validation(): void
    {
        $other = User::factory()->create();
        $this->actingAs($this->makeCustomer());

        $this->put(route('settings.profile'), ['first_name' => '', 'email' => $other->email, 'birthday' => '2999-01-01'])
            ->assertSessionHasErrors(['first_name', 'email', 'birthday']);
        $this->put(route('settings.contact'), ['phone' => 'abc'])->assertSessionHasErrors('phone');
    }

    public function test_avatar_upload_replaces_the_old_file(): void
    {
        Storage::fake('public');
        $me = $this->makeCustomer();
        $this->actingAs($me);

        $this->post(route('settings.avatar'), ['avatar' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $first = $me->fresh()->avatar_path;
        $this->post(route('settings.avatar'), ['avatar' => UploadedFile::fake()->image('b.jpg')]);

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($me->fresh()->avatar_path);
        $this->post(route('settings.avatar'), ['avatar' => UploadedFile::fake()->create('x.pdf', 5)])->assertSessionHasErrors('avatar');
    }

    public function test_password_change_requires_the_old_password(): void
    {
        $me = $this->makeCustomer();
        $this->actingAs($me);

        $this->put(route('settings.password'), ['old_password' => 'wrong', 'new_password' => 'N3w!Password', 'confirm_password' => 'N3w!Password'])
            ->assertSessionHasErrors('old_password');
        $this->put(route('settings.password'), ['old_password' => 'password', 'new_password' => 'N3w!Password', 'confirm_password' => 'different'])
            ->assertSessionHasErrors('confirm_password');
        $this->put(route('settings.password'), ['old_password' => 'password', 'new_password' => 'N3w!Password', 'confirm_password' => 'N3w!Password'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('N3w!Password', $me->fresh()->password));
    }

    public function test_admin_settings_and_user_detail_and_dashboard(): void
    {
        $admin = $this->makeAdmin();
        $customer = User::factory()->create(['name' => 'Detail Person']);
        $this->actingAs($admin);

        $this->get(route('admin.settings.account'))->assertOk()->assertSee($admin->email);
        $this->put(route('admin.settings.profile'), ['first_name' => 'Boss', 'email' => $admin->email])->assertSessionHasNoErrors();
        $this->assertSame('Boss', $admin->fresh()->name);
        $this->get(route('admin.users.show', $customer))->assertOk()->assertSee('Detail Person');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Registered Users')->assertSee('No sales yet');
        $this->get(route('admin.dashboard', ['week' => 'last', 'product' => 'x']))->assertOk()->assertSee('Report for last week');

        $this->actingAs($customer)->get(route('admin.users.show', $admin))->assertForbidden();
        $this->put(route('admin.settings.profile'), ['first_name' => 'x', 'email' => 'x@y.com'])->assertForbidden();
    }

    public function test_dashboard_shows_real_sales(): void
    {
        $order = Order::factory()->create(['total' => 1234]);
        $order->items()->create(['name' => 'Best Seller', 'unit_price' => 617, 'quantity' => 2]);

        $this->actingAs($this->makeAdmin())->get(route('admin.dashboard'))->assertOk()->assertSee('1,234.00')->assertSee('Best Seller');
    }

    public function test_deleting_a_seller_takes_their_listings_off_sale(): void
    {
        $seller = $this->makeCustomer();
        $listing = Listing::factory()->create();
        $listing->forceFill(['seller_id' => $seller->id])->save();

        $this->actingAs($this->makeAdmin())->delete(route('admin.users.destroy', $seller))->assertRedirect(route('admin.users'));

        $this->assertSame('inactive', $listing->fresh()->status);
    }
}
