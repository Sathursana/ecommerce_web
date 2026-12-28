<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\WishlistItem;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    use ApiResponse;

    public function __construct(private CartService $cart)
    {
    }

    public function index()
    {
        $items = WishlistItem::with(['product.category', 'product.brand'])
            ->where('user_id', Auth::id())
            ->orderByDesc('id')
            ->get()
            ->map(function (WishlistItem $item) {
                $product = $item->product;

                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product' => $product ? [
                        'id' => $product->id,
                        'name' => $product->name,
                        'slug' => $product->slug,
                        'regular_price' => (float) $product->regular_price,
                        'sale_price' => $product->sale_price !== null && $product->sale_price !== '' ? (float) $product->sale_price : null,
                        'image' => $product->image ? asset('uploads/products/'.$product->image) : null,
                    ] : null,
                ];
            });

        return $this->success($items);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        WishlistItem::firstOrCreate([
            'user_id' => Auth::id(),
            'product_id' => $data['product_id'],
        ]);

        return $this->success(null, 'Added to wishlist', 201);
    }

    public function destroy($id)
    {
        $item = WishlistItem::where('user_id', Auth::id())->where('id', $id)->first();
        if (! $item) {
            return $this->error('Wishlist item not found', 404);
        }

        $item->delete();

        return $this->success(null, 'Removed from wishlist');
    }

    public function clear()
    {
        WishlistItem::where('user_id', Auth::id())->delete();

        return $this->success(null, 'Wishlist cleared');
    }

    public function moveToCart($id)
    {
        $item = WishlistItem::with('product')->where('user_id', Auth::id())->where('id', $id)->first();
        if (! $item || ! $item->product) {
            return $this->error('Wishlist item not found', 404);
        }

        $product = $item->product;
        $price = $product->sale_price !== null && $product->sale_price !== ''
            ? (float) $product->sale_price
            : (float) $product->regular_price;

        $cartItem = CartItem::firstOrNew([
            'user_id' => Auth::id(),
            'product_id' => $product->id,
        ]);
        $cartItem->quantity = ($cartItem->exists ? $cartItem->quantity : 0) + 1;
        $cartItem->price = $price;
        $cartItem->save();

        $item->delete();

        return $this->success($this->cart->summary(Auth::user()), 'Moved to cart');
    }
}
