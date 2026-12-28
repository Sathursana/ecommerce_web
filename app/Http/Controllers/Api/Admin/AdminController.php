<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Slide;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class AdminController extends Controller
{
    use ApiResponse;

    public function dashboard()
    {
        $orders = Order::orderByDesc('created_at')->take(10)->get();
        $stats = DB::select("Select sum(total) As TotalAmount,
            sum(if(status='ordered',total,0)) As TotalOrderedAmount,
            sum(if(status='delivered',total,0)) As TotalDeliveredAmount,
            sum(if(status='canceled',total,0)) As TotalCanceledAmount,
            Count(*) As Total,
            sum(if(status='ordered',1,0)) As TotalOrdered,
            sum(if(status='delivered',1,0)) As TotalDelivered,
            sum(if(status='canceled',1,0)) As TotalCanceled
            From Orders");

        return $this->success([
            'stats' => $stats[0] ?? null,
            'recent_orders' => $orders,
        ]);
    }

    public function products(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $products = Product::with(['category', 'brand'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('SKU', 'like', '%'.$q.'%');
                });
            })
            ->orderByDesc('id')
            ->paginate(12);

        return $this->success($products);
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'name' => 'required',
            'slug' => 'nullable|unique:products,slug',
            'short_description' => 'required',
            'description' => 'required',
            'regular_price' => 'required|numeric',
            'sale_price' => 'nullable|numeric',
            'SKU' => 'required',
            'stock_status' => 'required|in:instock,outofstock',
            'featured' => 'required|boolean',
            'quantity' => 'required|integer',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'image' => 'nullable|image|mimes:png,jpg,jpeg|max:10240',
        ]);

        $product = new Product();
        $product->fill(collect($data)->except('image')->toArray());
        $product->slug = $data['slug'] ?? Str::slug($data['name']);
        $product->featured = (bool) $data['featured'];

        if ($request->hasFile('image')) {
            $fileName = Carbon::now()->timestamp.'.'.$request->file('image')->extension();
            $this->storeProductImage($request->file('image'), $fileName);
            $product->image = $fileName;
        }

        $product->save();

        return $this->success($product->load(['category', 'brand']), 'Product created', 201);
    }

    public function updateProduct(Request $request, $id)
    {
        $product = Product::find($id);
        if (! $product) {
            return $this->error('Product not found', 404);
        }

        $data = $request->validate([
            'name' => 'sometimes|required',
            'slug' => 'sometimes|nullable|unique:products,slug,'.$id,
            'short_description' => 'sometimes|required',
            'description' => 'sometimes|required',
            'regular_price' => 'sometimes|required|numeric',
            'sale_price' => 'nullable|numeric',
            'SKU' => 'sometimes|required',
            'stock_status' => 'sometimes|required|in:instock,outofstock',
            'featured' => 'sometimes|required|boolean',
            'quantity' => 'sometimes|required|integer',
            'category_id' => 'sometimes|required|exists:categories,id',
            'brand_id' => 'sometimes|required|exists:brands,id',
            'image' => 'nullable|image|mimes:png,jpg,jpeg|max:10240',
        ]);

        $product->fill(collect($data)->except('image')->toArray());
        if (isset($data['name']) && empty($data['slug'])) {
            $product->slug = Str::slug($data['name']);
        }

        if ($request->hasFile('image')) {
            $fileName = Carbon::now()->timestamp.'.'.$request->file('image')->extension();
            $this->storeProductImage($request->file('image'), $fileName);
            $product->image = $fileName;
        }

        $product->save();

        return $this->success($product->load(['category', 'brand']), 'Product updated');
    }

    public function deleteProduct($id)
    {
        $product = Product::find($id);
        if (! $product) {
            return $this->error('Product not found', 404);
        }

        $product->delete();

        return $this->success(null, 'Product deleted');
    }

    public function orders(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $orders = Order::with('transaction')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('phone', 'like', '%'.$q.'%')
                        ->orWhere('id', 'like', '%'.$q.'%')
                        ->orWhere('status', 'like', '%'.$q.'%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate(12);

        return $this->success($orders);
    }

    public function orderDetails($id)
    {
        $order = Order::with(['orderItems.product', 'transaction', 'user'])->find($id);
        if (! $order) {
            return $this->error('Order not found', 404);
        }

        return $this->success($order);
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => 'required|in:ordered,delivered,canceled',
        ]);

        $order = Order::find($id);
        if (! $order) {
            return $this->error('Order not found', 404);
        }

        $order->status = $data['status'];
        if ($data['status'] === 'delivered') {
            $order->delivered_date = now()->toDateString();
            $transaction = Transaction::where('order_id', $order->id)->first();
            if ($transaction) {
                $transaction->status = 'approved';
                $transaction->save();
            }
        } elseif ($data['status'] === 'canceled') {
            $order->canceled_date = now()->toDateString();
        }
        $order->save();

        return $this->success($order->fresh(['transaction']), 'Order status updated');
    }

    public function brands()
    {
        return $this->success(Brand::orderBy('name')->paginate(20));
    }

    public function categories()
    {
        return $this->success(Category::orderBy('name')->paginate(20));
    }

    public function coupons()
    {
        return $this->success(Coupon::orderByDesc('id')->paginate(20));
    }

    public function slides()
    {
        return $this->success(Slide::orderByDesc('id')->paginate(20));
    }

    public function contacts()
    {
        return $this->success(Contact::orderByDesc('id')->paginate(20));
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return $this->success(['products' => [], 'orders' => []]);
        }

        $products = Product::where('name', 'like', '%'.$q.'%')
            ->orWhere('SKU', 'like', '%'.$q.'%')
            ->take(5)
            ->get();

        $orders = Order::where('name', 'like', '%'.$q.'%')
            ->orWhere('phone', 'like', '%'.$q.'%')
            ->orWhere('id', 'like', '%'.$q.'%')
            ->take(5)
            ->get();

        return $this->success(compact('products', 'orders'));
    }

    private function storeProductImage($image, string $imageName): void
    {
        $destinationPath = public_path('uploads/products');
        $destinationPathThumbnail = public_path('uploads/products/th');

        if (! File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0755, true);
        }
        if (! File::exists($destinationPathThumbnail)) {
            File::makeDirectory($destinationPathThumbnail, 0755, true);
        }

        $img = Image::read($image->path());
        $img->cover(540, 689, 'top');
        $img->save($destinationPath.'/'.$imageName);

        $img = Image::read($image->path());
        $img->cover(104, 104, 'top');
        $img->save($destinationPathThumbnail.'/'.$imageName);
    }
}
