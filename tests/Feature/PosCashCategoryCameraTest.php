<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
}
