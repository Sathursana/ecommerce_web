<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    use ApiResponse;

    public function __construct(private CartService $cart)
    {
    }

    public function index()
    {
        return $this->success($this->cart->summary(Auth::user()));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $product = Product::findOrFail($data['product_id']);
        $qty = $data['quantity'] ?? 1;
        $price = $product->sale_price !== null && $product->sale_price !== ''
            ? (float) $product->sale_price
            : (float) $product->regular_price;

        $item = CartItem::firstOrNew([
            'user_id' => Auth::id(),
            'product_id' => $product->id,
        ]);

        $item->quantity = ($item->exists ? $item->quantity : 0) + $qty;
        $item->price = $price;
        $item->save();

        return $this->success($this->cart->summary(Auth::user()), 'Product added to cart', 201);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $item = CartItem::where('user_id', Auth::id())->where('id', $id)->first();
        if (! $item) {
            return $this->error('Cart item not found', 404);
        }

        $item->quantity = $data['quantity'];
        $item->save();

        return $this->success($this->cart->summary(Auth::user()), 'Cart updated');
    }

    public function destroy($id)
    {
        $item = CartItem::where('user_id', Auth::id())->where('id', $id)->first();
        if (! $item) {
            return $this->error('Cart item not found', 404);
        }

        $item->delete();

        return $this->success($this->cart->summary(Auth::user()), 'Item removed');
    }

    public function clear()
    {
        CartItem::where('user_id', Auth::id())->delete();

        return $this->success($this->cart->summary(Auth::user()), 'Cart cleared');
    }

    public function applyCoupon(Request $request)
    {
        $data = $request->validate([
            'coupon_code' => 'required|string',
        ]);

        $code = trim($data['coupon_code']);
        $coupon = Coupon::where('code', $code)->first();
        $subtotal = $this->cart->subtotal(Auth::user());

        if (! $coupon) {
            return $this->error('Invalid coupon code');
        }

        if (Carbon::parse($coupon->expiry_date)->lt(Carbon::today())) {
            return $this->error('This coupon has expired');
        }

        if ((float) $coupon->cart_value > $subtotal) {
            return $this->error('Cart subtotal must be at least '.$coupon->cart_value);
        }

        CartItem::where('user_id', Auth::id())->update(['coupon_code' => $coupon->code]);

        return $this->success($this->cart->summary(Auth::user()), 'Coupon applied');
    }

    public function removeCoupon()
    {
        CartItem::where('user_id', Auth::id())->update(['coupon_code' => null]);

        return $this->success($this->cart->summary(Auth::user()), 'Coupon removed');
    }
}
