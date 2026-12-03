<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::transaction(function () {
            // Remove only the obsolete seeded demo item; never delete sales history.
            $products = DB::table('product_pages')->where('name', 'Fresh Apples Pack')->where('description', 'Fresh Produce')->get();
            foreach ($products as $product) {
                $posIds = DB::table('pos_products')->where('website_product_id', $product->id)->orWhere('id', $product->pos_product_id)->pluck('id');
                if (DB::table('order_products')->where('product_id', $product->id)->exists()
                    || DB::table('pos_order_items')->whereIn('product_id', $posIds)->exists()) {
                    throw new RuntimeException('The obsolete demo product has sales history. Archive it before running this cleanup.');
                }
                DB::table('pos_products')->whereIn('id', $posIds)->delete();
                DB::table('product_pages')->where('id', $product->id)->delete();
            }
            if (!DB::table('product_pages')->where('description', 'Fresh Produce')->exists()) {
                DB::table('categories')->where('name', 'Fresh Produce')->delete();
                DB::table('pos_categories')->where('name', 'Fresh Produce')->delete();
            }
            foreach (DB::table('home_slides')->get() as $slide) {
                $changes = [];
                foreach (['main_header', 'small_header'] as $field) {
                    $value = preg_replace('/fresh produce/i', 'everyday essentials', $slide->$field ?? '');
                    if ($value !== ($slide->$field ?? '')) {
                        $changes[$field] = $value;
                    }
                }
                if ($changes) {
                    DB::table('home_slides')->where('id', $slide->id)->update($changes);
                }
            }
        });
    }
    public function down(): void
    {
        // Retired demo content must not be reintroduced by a schema rollback.
    }
};
