<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SuperadminSalesResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_clear_both_sales_and_restore_pos_stock(): void
    {
        $branch = Branch::create(['name' => 'Reset Shop', 'code' => 'RESET', 'is_active' => true]);
        $product = DB::table('pos_products')->insertGetId(['branch_id' => $branch->id, 'code' => 'RESET-1', 'name' => 'Item', 'price' => 10, 'stock' => 4, 'created_at' => now(), 'updated_at' => now()]);
        $staff = User::factory()->create(['role' => 'cashier', 'is_active' => true]);
        $posOrder = DB::table('pos_orders')->insertGetId(['branch_id' => $branch->id, 'code' => 'POS-RESET', 'customer_name' => 'Test', 'cashier_user_id' => $staff->id, 'grand_total' => 10, 'status' => 'paid', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('pos_order_items')->insert(['order_id' => $posOrder, 'product_id' => $product, 'qty' => 2, 'price' => 10, 'total' => 20, 'created_at' => now(), 'updated_at' => now()]);
        $webOrder = Order::create(['branch_id' => $branch->id, 'user_id' => $staff->id, 'total' => 10]);
        OrderProduct::create(['branch_id' => $branch->id, 'order_id' => $webOrder->id, 'user_id' => $staff->id, 'product_id' => $product, 'product_name' => 'Item', 'quantity' => 1, 'price' => 10, 'total' => 10, 'subtotal' => 10, 'username' => 'Test', 'phone' => '0240000000', 'address' => 'Test', 'status' => 'pending']);

        $this->actingAs(User::factory()->create(['role' => 'superadmin', 'is_admin' => 2, 'is_active' => true]))
            ->post(route('superadmin.maintenance.clear-sales'), ['scope' => 'both', 'confirmation' => 'CLEAR BOTH SALES'])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseCount('pos_orders', 0);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_products', 0);
        $this->assertDatabaseHas('pos_products', ['id' => $product, 'stock' => 6]);
    }
}
