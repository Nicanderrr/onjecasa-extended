<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function product(): array
    {
        $branch = Branch::create(['name' => 'Delete Shop', 'code' => 'DELETE', 'is_active' => true]);
        $user = User::factory()->create(['role' => 'admin', 'is_admin' => 1, 'is_active' => true]);
        $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);
        $id = DB::table('pos_products')->insertGetId(['branch_id' => $branch->id, 'code' => 'DEL001', 'name' => 'Test deletion', 'price' => 5, 'stock' => 2]);
        return [$id, $branch, $user];
    }

    public function test_unused_product_is_deleted_and_does_not_return_from_branch_sync(): void
    {
        [$id, $branch] = $this->product();
        $this->delete(route('pos.admin.products.destroy', ['product' => $id, 'q' => 'Test', 'page' => 2]))
            ->assertRedirect(route('pos.admin.products.index', ['page' => 2, 'q' => 'Test']))->assertSessionHas('success');
        $this->assertDatabaseMissing('pos_products', ['id' => $id]);
        $this->assertDatabaseHas('branch_product_exclusions', ['branch_id' => $branch->id, 'product_code' => 'DEL001']);
        $this->assertDatabaseHas('pos_audit_trails', ['event' => 'product_deleted', 'auditable_id' => $id]);
    }

    public function test_product_used_in_sales_shows_reason_without_losing_history_or_excluding_product(): void
    {
        [$id, $branch, $user] = $this->product();
        $order = DB::table('pos_orders')->insertGetId(['branch_id' => $branch->id, 'code' => 'SALE1', 'customer_name' => 'Walk-in', 'cashier_user_id' => $user->id, 'grand_total' => 5, 'status' => 'paid']);
        DB::table('pos_order_items')->insert(['order_id' => $order, 'product_id' => $id, 'qty' => 1, 'price' => 5, 'total' => 5]);
        $this->delete(route('pos.admin.products.destroy', $id))->assertRedirect()->assertSessionHas('error');
        $this->get(route('pos.admin.products.index'))->assertOk()->assertSee('cannot be deleted because it appears in sales history');
        $this->assertDatabaseHas('pos_products', ['id' => $id]);
        $this->assertDatabaseHas('pos_order_items', ['order_id' => $order, 'product_id' => $id]);
        $this->assertDatabaseMissing('branch_product_exclusions', ['branch_id' => $branch->id, 'product_code' => 'DEL001']);
        $this->assertDatabaseMissing('pos_audit_trails', ['event' => 'product_deleted']);
    }

    public function test_missing_and_other_branch_products_cannot_report_false_success(): void
    {
        [$id] = $this->product();
        $other = Branch::create(['name' => 'Other', 'code' => 'OTHERDEL', 'is_active' => true]);
        $this->withSession(['active_branch_id' => $other->id])->delete(route('pos.admin.products.destroy', $id))->assertNotFound();
        $this->delete(route('pos.admin.products.destroy', 999999))->assertNotFound();
        $this->assertDatabaseHas('pos_products', ['id' => $id]);
        $this->assertDatabaseCount('branch_product_exclusions', 0);
    }
}
