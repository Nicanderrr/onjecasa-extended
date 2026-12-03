<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class HomepageFeatures
{
    public static function defaults(): array
    {
        return [
            ['title' => 'Everyday essentials in one place', 'description' => 'Groceries, household goods, and add-ons are managed from the same database that powers the shop and POS.'],
            ['title' => 'Admin-controlled homepage photos', 'description' => 'Superadmin and website admin users can update the homepage hero images, headers, and media from the existing homepage editor.'],
            ['title' => 'Cart, checkout, and order history', 'description' => 'Customers can browse live stock, add products to cart, checkout, and return to track their orders.'],
            ['title' => 'Branch and POS connected', 'description' => 'Products, categories, stock, orders, receipts, and branch users stay connected through the backend.'],
        ];
    }

    public static function get(): array
    {
        $saved = json_decode(DB::table('pos_settings')->where('key', 'homepage_features')->value('value') ?? 'null', true);

        return is_array($saved) && count($saved) === 4 ? $saved : self::defaults();
    }
}
