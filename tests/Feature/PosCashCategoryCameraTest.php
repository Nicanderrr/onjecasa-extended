<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PosCashCategoryCameraTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_product_can_be_assigned_to_branch_category_and_camera_input_is_available(): void
    {
        $branch = Branch::create(['name' => 'POS Shop', 'code' => 'POSCAM', 'is_active' => true]);
        $category = DB::table('pos_categories')->insertGetId(['branch_id' => $branch->id, 'name' => 'Drinks', 'code' => 'DRINKS', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_admin' => 1, 'is_active' => true]))
            ->withSession(['active_branch_id' => $branch->id]);

        $this->get(route('pos.admin.products.create'))->assertOk()->assertSee('Product Category')->assertSee('Take Photo');
        $this->post(route('pos.admin.products.store'), [
            'name' => 'Bottle', 'code' => 'BOT-1', 'category_id' => $category, 'cost_price' => 2, 'price' => 5, 'stock' => 10,
        ])->assertRedirect();
        $this->assertDatabaseHas('pos_products', ['code' => 'BOT-1', 'category_id' => $category]);
    }

    public function test_cash_received_must_cover_total_and_change_is_saved(): void
    {
        $branch = Branch::create(['name' => 'Cash Shop', 'code' => 'CASH01', 'is_active' => true]);
        $product = DB::table('pos_products')->insertGetId(['branch_id' => $branch->id, 'code' => 'CASH-1', 'name' => 'Item', 'cost_price' => 2, 'price' => 10, 'stock' => 5, 'created_at' => now(), 'updated_at' => now()]);
        $user = User::factory()->create(['role' => 'admin', 'is_admin' => 1, 'is_active' => true]);
        $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);
        $common = ['customer_name' => 'Walk in', 'payment_method' => 'Cash', 'items' => [['product_id' => $product, 'qty' => 1]]];
        $this->post(route('pos.admin.orders.store'), $common + ['amount_received' => 9])->assertSessionHasErrors('amount_received');
        $this->post(route('pos.admin.orders.store'), $common + ['amount_received' => 15])->assertRedirect();
        $payment = DB::table('pos_payments')->latest('id')->first();
        $this->assertSame(15.0, (float) $payment->amount_received);
        $this->assertSame(5.0, (float) $payment->change_due);
    }

    public function test_offline_sync_sends_receipt_sms_from_hosted_receipt(): void
    {
        $branch = Branch::create(['name' => 'Sync Shop', 'code' => 'SYNC01', 'is_active' => true]);
        $product = DB::table('pos_products')->insertGetId(['branch_id' => $branch->id, 'code' => 'SYNC-1', 'name' => 'Item', 'cost_price' => 2, 'price' => 10, 'stock' => 5, 'created_at' => now(), 'updated_at' => now()]);
        $cashier = User::factory()->create(['role' => 'cashier', 'is_active' => true]);
        config(['offline_pos.sync_token' => 'sync-secret', 'services.zeckta.api_key' => 'zeckta-secret']);
        Http::fake(['https://api.zeckta.com/*' => Http::response(['success' => true], 200)]);

        $response = $this->withHeader('Authorization', 'Bearer sync-secret')->postJson(route('api.pos.offline-sales.store'), [
            'source_uuid' => 'offline-test-1', 'source_system' => 'local-pos', 'code' => 'OFF-1', 'branch_code' => $branch->code,
            'customer_name' => 'Walk in', 'customer_phone' => '+233241234567', 'cashier_email' => $cashier->email,
            'grand_total' => 10, 'status' => 'paid', 'items' => [['product_code' => 'SYNC-1', 'product_name' => 'Item', 'qty' => 1, 'price' => 10, 'total' => 10]],
            'payment' => ['method' => 'Cash', 'amount' => 10, 'amount_received' => 10, 'change_due' => 0],
        ]);

        $response->assertOk()->assertJsonPath('status', 'imported')->assertJsonPath('sms_sent', true);
        $this->assertDatabaseHas('pos_orders', ['source_uuid' => 'offline-test-1', 'customer_phone' => '+233241234567']);
        $this->assertNotNull(DB::table('pos_orders')->where('source_uuid', 'offline-test-1')->value('receipt_sms_sent_at'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.zeckta.com') && str_contains($request['message'], '/r/'));
    }
}
