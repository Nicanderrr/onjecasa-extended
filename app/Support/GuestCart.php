<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\ProductPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuestCart
{
    public static function items()
    {
        $stored = session('guest_cart', []);
        $products = ProductPage::whereIn('id', array_column($stored, 'product_id'))->get()->keyBy('id');
        return collect($stored)->map(function ($values, $id) use ($products) {
            if (! $product = $products->get($values['product_id'])) return null;
            $item = new Cart($values);
            $item->setKeyType('string');
            $item->id = $id;
            $item->setRelation('product', $product);
            return $item;
        })->filter()->values();
    }

    public static function add(array $values): void
    {
        $items = session('guest_cart', []);
        foreach ($items as $id => $item) {
            if ($item['product_id'] == $values['product_id'] && $item['size'] === $values['size'] && $item['color'] === $values['color'] && (float) $item['price'] === (float) $values['price']) {
                $items[$id]['quantity'] = min(9999, $item['quantity'] + $values['quantity']);
                session(['guest_cart' => $items]);
                return;
            }
        }
        abort_if(count($items) >= 100, 422, 'Your cart has reached 100 different items.');
        $items[(string) Str::uuid()] = $values;
        session(['guest_cart' => $items]);
    }

    public static function update(string $id, ?int $quantity): void
    {
        $items = session('guest_cart', []);
        abort_unless(isset($items[$id]), 404);
        if ($quantity === null) unset($items[$id]);
        else $items[$id]['quantity'] = $quantity;
        session(['guest_cart' => $items]);
    }

    public static function merge(int $userId): void
    {
        if (! session('guest_cart')) return;
        DB::transaction(function () use ($userId) {
            foreach (self::items() as $item) {
                $existing = Cart::where('user_id', $userId)->where('product_id', $item->product_id)
                    ->where('size', $item->size)->where('color', $item->color)->where('price', $item->price)->lockForUpdate()->first();
                if ($existing) {
                    $existing->update(['quantity' => min(9999, $existing->quantity + $item->quantity)]);
                } else {
                    Cart::create(['user_id' => $userId, 'product_id' => $item->product_id, 'quantity' => $item->quantity,
                        'size' => $item->size, 'color' => $item->color, 'price' => $item->price, 'notification' => false]);
                }
            }
        });
        session()->forget('guest_cart');
    }
}
