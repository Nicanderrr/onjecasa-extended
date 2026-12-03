<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\ProductPage;
use App\Models\User;
use App\Support\BusinessCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GuestCartAndBusinessCardTest extends TestCase
{
    use RefreshDatabase;

    private function product(): ProductPage
    {
        return ProductPage::create(['name' => 'Test Rice', 'description' => 'Pantry', 'price' => 12, 'stock' => 100]);
    }

    public function test_guests_can_add_view_update_remove_and_only_checkout_requires_account(): void
    {
        $product = $this->product();
        $this->post(route('addcart', $product), ['quantity' => 2])->assertRedirect()->assertSessionHas('guest_cart');
        $this->assertDatabaseCount('carts', 0);
        $this->get(route('view_cart'))->assertOk()->assertSee('Test Rice');
        $this->get('/')->assertOk()->assertSee('main-menu-three__cart-count">2</span>', false);
        $id = array_key_first(session('guest_cart'));
        $this->get(route('view_cart'))->assertOk()->assertSee(route('update_cart', $id), false)->assertSee(route('remove_cart', $id), false);
        $this->put(route('update_cart', $id), ['quantity' => 4])->assertRedirect();
        $this->assertSame(4, session('guest_cart')[$id]['quantity']);
        $this->put(route('update_cart', 'someone-elses-item'), ['quantity' => 1])->assertNotFound();
        $this->get(route('checkout'))->assertRedirect(route('register'))->assertSessionHas('url.intended', route('checkout'));
        $this->post(route('checkout.confirm'))->assertRedirect(route('login'));
        $this->delete(route('remove_cart', $id))->assertRedirect();
        $this->assertEmpty(session('guest_cart'));
        $this->post(route('addcart', $product), ['quantity' => -1])->assertSessionHasErrors('quantity');
    }

    public function test_registration_keeps_guest_cart_and_returns_to_checkout(): void
    {
        $product = $this->product();
        $this->post(route('addcart', $product), ['quantity' => 3]);
        $this->get(route('checkout'));
        $this->post('/register', ['name' => 'Shopper', 'email' => 'shopper@example.com', 'password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertRedirect(route('checkout'))->assertSessionMissing('guest_cart');
        $this->assertDatabaseHas('carts', ['user_id' => auth()->id(), 'product_id' => $product->id, 'quantity' => 3, 'price' => 12]);
        $this->get(route('checkout'))->assertOk();
    }

    public function test_login_merges_matching_cart_line_once(): void
    {
        $product = $this->product();
        $user = User::factory()->create();
        $this->post(route('addcart', $product), ['quantity' => 2]);
        $guest = array_values(session('guest_cart'))[0];
        Cart::create($guest + ['user_id' => $user->id, 'notification' => false]);
        $this->get(route('checkout'));
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('checkout'));
        $this->get(route('view_cart'))->assertOk();
        $this->get(route('view_cart'))->assertOk();
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseHas('carts', ['user_id' => $user->id, 'quantity' => 4]);
    }

    private function cardData(): array
    {
        return ['business_name' => 'ONJECASA', 'name' => 'Alex Example', 'job_title' => 'Business Owner',
            'phone' => '+233 20 123 4567', 'email' => 'alex@example.com', 'address' => 'Example Street, Accra',
            'website_url' => 'https://example.com', 'tagline' => 'Everyday essentials. Personal service.', 'published' => 1];
    }

    public function test_card_colors_and_logo_apply_to_exports_and_survive_detail_updates(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'superadmin', 'is_admin' => 2, 'is_active' => true]));
        $colors = ['primary_color' => '#112233', 'background_color' => '#fff0dd', 'text_color' => '#223344', 'back_text_color' => '#ffffff', 'accent_color' => '#ee9922'];
        $payload = array_merge($this->cardData(), $colors, ['logo' => \Illuminate\Http\UploadedFile::fake()->image('logo.png', 180, 90)]);
        $this->post(route('superadmin.business-card.update'), $payload + ['_method' => 'PUT'])->assertSessionHasNoErrors();
        $card = BusinessCard::details();
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($card['logo_path']);
        $this->assertStringStartsWith('data:image/png;base64,', BusinessCard::logoDataUri($card));
        $this->get(route('superadmin.business-card.artwork', 'front'))->assertOk()->assertSee('fill="#fff0dd"', false)->assertSee('fill="#223344"', false)->assertSee('data:image/png;base64,', false);
        $this->get(route('superadmin.business-card.artwork', 'back'))->assertOk()->assertSee('fill="#112233"', false)->assertSee('data:image/png;base64,', false);
        $this->get(route('business-card.show'))->assertOk()->assertSee('#112233')->assertSee('data:image/png;base64,', false);
        $this->put(route('superadmin.business-card.update'), $this->cardData())->assertSessionHasNoErrors();
        $this->assertSame($card['logo_path'], BusinessCard::details()['logo_path']);
        $this->assertSame('#ee9922', BusinessCard::details()['accent_color']);
        $this->put(route('superadmin.business-card.update'), $this->cardData() + ['remove_logo' => 1])->assertSessionHasNoErrors();
        $this->assertNull(BusinessCard::logoDataUri(BusinessCard::details()));
        $this->put(route('superadmin.business-card.update'), $this->cardData() + ['accent_color' => 'red;display:none'])->assertSessionHasErrors('accent_color');
        $this->post(route('superadmin.business-card.update'), $this->cardData() + ['_method' => 'PUT', 'logo' => \Illuminate\Http\UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')])->assertSessionHasErrors('logo');
    }

    public function test_superadmin_card_exports_and_public_page(): void
    {
        $this->get(route('business-card.show'))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'superadmin', 'is_admin' => 2, 'is_active' => true]));
        $this->get(route('superadmin.business-card.edit'))->assertOk()->assertSee('Card details');
        $this->put(route('superadmin.business-card.update'), $this->cardData())->assertSessionHasNoErrors()->assertRedirect();
        $this->get(route('business-card.show'))->assertOk()->assertSee('Alex Example')->assertSee('Save to Contacts')
            ->assertSee('id="card-front"', false)->assertSee('id="card-back"', false)
            ->assertSee('tel:+233201234567', false)->assertSee('mailto:alex@example.com', false)
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Example%20Street%2C%20Accra', false);
        $this->get(route('business-card.contact'))->assertOk()->assertSee('BEGIN:VCARD')->assertSee('FN:Alex Example');
        foreach (['front', 'back'] as $side) {
            $this->get(route('superadmin.business-card.artwork', $side))->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('width="91mm"', false);
        }
        $this->get(route('superadmin.business-card.qr', 'svg'))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $png = $this->get(route('superadmin.business-card.qr', 'png'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $png->getContent());
        $this->assertSame('https://example.com/business-card', BusinessCard::url(BusinessCard::details()));
        $this->get(route('superadmin.business-card.print'))->assertOk();
        $this->put(route('superadmin.business-card.update'), array_merge($this->cardData(), ['published' => 0]));
        $this->get(route('business-card.show'))->assertNotFound();
        $this->get(route('business-card.contact'))->assertNotFound();
    }

    public function test_card_editing_is_superadmin_only_and_rejects_unsafe_urls(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_admin' => 1, 'is_active' => true]));
        $this->put(route('superadmin.business-card.update'), $this->cardData())->assertRedirect(route('pos.admin.dashboard'));
        $this->assertFalse(DB::table('pos_settings')->where('key', 'business_card')->exists());
        $this->actingAs(User::factory()->create(['role' => 'superadmin', 'is_admin' => 2, 'is_active' => true]));
        $this->put(route('superadmin.business-card.update'), array_merge($this->cardData(), ['website_url' => 'javascript:alert(1)']))->assertSessionHasErrors('website_url');
        $this->put(route('superadmin.business-card.update'), array_merge($this->cardData(), ['website_url' => 'https://user:secret@example.com']))->assertSessionHasErrors('website_url');
    }
}
