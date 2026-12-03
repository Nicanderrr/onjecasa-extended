<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\HomepageFeatures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_cards_and_homepage_escapes_the_saved_text(): void
    {
        $admin = User::factory()->create(['is_admin' => 1, 'role' => 'admin']);
        $features = HomepageFeatures::defaults();
        $features[0]['title'] = 'Shop <script>alert(1)</script>';
        $features[0]['description'] = 'Our updated shop description.';
        $this->actingAs($admin)->post(route('homepage.features.update'), ['features' => $features])
            ->assertSessionHasNoErrors()->assertRedirect(route('home_slide'));
        $this->assertSame($features, HomepageFeatures::get());
        $this->get(route('home_slide'))->assertOk()->assertSee('Homepage feature cards')->assertSee($features[0]['title']);
        $this->get('/')->assertOk()->assertSee($features[0]['title'])->assertSee($features[0]['description'])
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_invalid_cards_do_not_overwrite_saved_values(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => 2, 'role' => 'superadmin']));
        $features = HomepageFeatures::defaults();
        $this->post(route('homepage.features.update'), ['features' => $features])->assertSessionHasNoErrors();
        $features[0]['title'] = '';
        $features[1]['description'] = str_repeat('x', 501);
        $this->post(route('homepage.features.update'), ['features' => $features])
            ->assertSessionHasErrors(['features.0.title', 'features.1.description']);
        $this->assertSame(HomepageFeatures::defaults(), HomepageFeatures::get());
    }

    public function test_defaults_and_non_admin_access(): void
    {
        $this->assertSame(HomepageFeatures::defaults(), HomepageFeatures::get());
        $payload = ['features' => HomepageFeatures::defaults()];
        $this->post(route('homepage.features.update'), $payload)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => 0, 'role' => 'cashier']))
            ->post(route('homepage.features.update'), $payload)->assertRedirect(route('home_page'));
        $this->assertDatabaseMissing('pos_settings', ['key' => 'homepage_features']);
    }
}
