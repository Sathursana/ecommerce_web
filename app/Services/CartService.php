<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\User;
use Carbon\Carbon;

class CartService
{
    public function items(User $user)
    {
        return CartItem::with(['product.category', 'product.brand'])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();
    }

    public function subtotal(User $user): float
    {
        return (float) CartItem::where('user_id', $user->id)
            ->get()
            ->sum(fn (CartItem $item) => $item->price * $item->quantity);
    }

    public function summary(User $user): array
    {
        $items = $this->items($user);
        $subtotal = $this->subtotal($user);
        $couponCode = optional($items->firstWhere('coupon_code', '!=', null))->coupon_code;
        $discount = 0.0;
        $coupon = null;

        if ($couponCode) {
            $coupon = Coupon::where('code', $couponCode)->first();
            if ($coupon && Carbon::parse($coupon->expiry_date)->gte(Carbon::today()) && (float) $coupon->cart_value <= $subtotal) {
                if ($coupon->type === 'percent') {
                    $discount = min(($subtotal * min((float) $coupon->value, 100)) / 100, $subtotal);
                } else {
                    $discount = min((float) $coupon->value, $subtotal);
                }
            } else {
                CartItem::where('user_id', $user->id)->update(['coupon_code' => null]);
                $couponCode = null;
                $coupon = null;
            }
        }

        $subtotalAfterDiscount = max($subtotal - $discount, 0);
        $taxRate = (float) config('cart.tax', 21);
        $tax = ($subtotalAfterDiscount * $taxRate) / 100;
        $total = $subtotalAfterDiscount + $tax;

        return [
            'items' => $items->map(fn (CartItem $item) => $this->formatItem($item))->values(),
            'count' => $items->sum('quantity'),
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'tax' => round($tax, 2),
            'total' => round($total, 2),
            'tax_rate' => $taxRate,
            'coupon' => $coupon ? [
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => (float) $coupon->value,
                'cart_value' => (float) $coupon->cart_value,
            ] : null,
        ];
    }

    public function formatItem(CartItem $item): array
    {
        $product = $item->product;

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'price' => (float) $item->price,
            'line_total' => round($item->price * $item->quantity, 2),
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'image' => $product->image ? asset('uploads/products/'.$product->image) : null,
                'stock_status' => $product->stock_status,
            ] : null,
        ];
    }
}
