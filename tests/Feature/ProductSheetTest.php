<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ProductSheetController;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductSheetTest extends TestCase
{
    use RefreshDatabase;

    private function setupSheet(): array
    {
        $branch = Branch::create(['name' => 'Sheet Shop', 'code' => 'SHEET', 'is_active' => true]);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_admin' => 1, 'is_active' => true]))
            ->withSession(['active_branch_id' => $branch->id]);
        $rows = [];
        foreach (['00123', '00456'] as $code) {
            $id = DB::table('pos_products')->insertGetId(['branch_id' => $branch->id, 'code' => $code, 'name' => 'Product '.$code, 'description' => '', 'cost_price' => 2, 'price' => 4, 'stock' => 10, 'image' => 'keep.jpg', 'created_at' => now(), 'updated_at' => now()]);
            $product = DB::table('pos_products')->find($id);
            $rows[] = ['id' => $id, 'revision' => ProductSheetController::revision($product)] + array_intersect_key((array) $product, array_flip(ProductSheetController::FIELDS));
        }
        return ['branch_id' => $branch->id, 'rows' => $rows];
    }

    public function test_sheet_saves_multiple_products_and_keeps_images(): void
    {
        $data = $this->setupSheet();
        $this->get(route('pos.admin.products.sheet'))->assertOk()->assertSee('00123')->assertSee('Save Changes')->assertSee('js/product-sheet.js?v=')->assertSee('The product editor could not load.');
        $data['rows'][0]['stock'] = 25;
        $data['rows'][1]['cost_price'] = '3.25';
        $data['rows'][1]['price'] = '6.50';
        $this->patchJson(route('pos.admin.products.sheet.update'), $data)->assertOk()->assertJsonCount(2, 'rows');
        $this->assertDatabaseHas('pos_products', ['id' => $data['rows'][0]['id'], 'stock' => 25, 'image' => 'keep.jpg', 'code' => '00123']);
        $this->assertDatabaseHas('pos_products', ['id' => $data['rows'][1]['id'], 'cost_price' => 3.25, 'price' => 6.50]);
    }

    public function test_stale_stock_rolls_back_entire_batch(): void
    {
        $data = $this->setupSheet();
        DB::table('pos_products')->where('id', $data['rows'][1]['id'])->update(['stock' => 9]);
        $data['rows'][0]['stock'] = 30;
        $this->patchJson(route('pos.admin.products.sheet.update'), $data)->assertUnprocessable()->assertJsonValidationErrors('rows.1.revision');
        $this->assertDatabaseHas('pos_products', ['id' => $data['rows'][0]['id'], 'stock' => 10]);
        $this->assertDatabaseHas('pos_products', ['id' => $data['rows'][1]['id'], 'stock' => 9]);
    }

    public function test_branch_sync_keeps_existing_branch_stock_and_search_filters(): void
    {
        $data = $this->setupSheet();
        $other = Branch::create(['name' => 'Second Shop', 'code' => 'SECOND', 'is_active' => true]);
        $copy = (array) DB::table('pos_products')->find($data['rows'][0]['id']);
        unset($copy['id']);
        $copy['branch_id'] = $other->id; $copy['stock'] = 7;
        $otherId = DB::table('pos_products')->insertGetId($copy);
        $data['rows'][0]['price'] = '8.50'; $data['rows'][0]['stock'] = 20;
        $this->patchJson(route('pos.admin.products.sheet.update'), $data)->assertOk();
        $this->assertDatabaseHas('pos_products', ['id' => $otherId, 'price' => 8.50, 'stock' => 7]);
        $this->get(route('pos.admin.products.sheet', ['q' => '00123']))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 1);
        $this->withSession(['active_branch_id' => 'overall'])->get(route('pos.admin.products.sheet'))
            ->assertOk()->assertSee('Select a branch above');
        $this->patchJson(route('pos.admin.products.sheet.update'), $data)->assertStatus(409);
    }

    public function test_invalid_values_duplicate_codes_and_wrong_branch_are_rejected(): void
    {
        $data = $this->setupSheet();
        $bad = $data; $bad['rows'][0]['stock'] = -1; $bad['rows'][1]['price'] = '2.123';
        $this->patchJson(route('pos.admin.products.sheet.update'), $bad)->assertUnprocessable()->assertJsonValidationErrors(['rows.0.stock', 'rows.1.price']);
        $bad = $data; $bad['rows'][0]['code'] = $bad['rows'][1]['code'];
        $this->patchJson(route('pos.admin.products.sheet.update'), $bad)->assertUnprocessable();
        $bad = $data; $bad['branch_id']++;
        $this->patchJson(route('pos.admin.products.sheet.update'), $bad)->assertStatus(409);
        $other = Branch::create(['name' => 'Other Shop', 'code' => 'OTHER', 'is_active' => true]);
        DB::table('pos_products')->where('id', $data['rows'][1]['id'])->update(['branch_id' => $other->id]);
        $this->patchJson(route('pos.admin.products.sheet.update'), $data)->assertUnprocessable();
        $this->actingAs(User::factory()->create(['role' => 'cashier', 'is_admin' => 0, 'is_active' => true]));
        $this->get(route('pos.admin.products.sheet'))->assertForbidden();
        $this->patchJson(route('pos.admin.products.sheet.update'), $data)->assertForbidden();
    }
}
