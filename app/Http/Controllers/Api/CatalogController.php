<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Slide;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    use ApiResponse;

    public function home()
    {
        $slides = Slide::where('status', 1)->orderByDesc('id')->take(5)->get()->map(fn ($s) => [
            'id' => $s->id,
            'tagline' => $s->tagline,
            'title' => $s->title,
            'subtitle' => $s->subtitle,
            'link' => $s->link,
            'image' => $s->image ? asset('uploads/slides/'.$s->image) : null,
        ]);

        $categories = Category::orderBy('name')->get()->map(fn ($c) => $this->categoryPayload($c));
        $featured = Product::with(['category', 'brand'])->where('featured', 1)->take(8)->get()->map(fn ($p) => $this->productPayload($p));
        $sale = Product::with(['category', 'brand'])
            ->whereNotNull('sale_price')
            ->where('sale_price', '<>', '')
            ->inRandomOrder()
            ->take(8)
            ->get()
            ->map(fn ($p) => $this->productPayload($p));

        return $this->success([
            'slides' => $slides,
            'categories' => $categories,
            'featured_products' => $featured,
            'sale_products' => $sale,
        ]);
    }

    public function products(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $size = min(max((int) $request->query('size', 12), 1), 50);
        $order = (int) $request->query('order', -1);
        $brands = array_filter(explode(',', (string) $request->query('brands', '')));
        $categories = array_filter(explode(',', (string) $request->query('categories', '')));
        $min = (int) $request->query('min', 1);
        $max = (int) $request->query('max', 100000);

        [$column, $direction] = match ($order) {
            1 => ['created_at', 'DESC'],
            2 => ['created_at', 'ASC'],
            3 => ['sale_price', 'DESC'],
            4 => ['sale_price', 'ASC'],
            default => ['id', 'DESC'],
        };

        $products = Product::with(['category', 'brand'])
            ->when($brands, fn ($query) => $query->whereIn('brand_id', $brands))
            ->when($categories, fn ($query) => $query->whereIn('category_id', $categories))
            ->where(function ($query) use ($min, $max) {
                $query->whereBetween('regular_price', [$min, $max])
                    ->orWhereBetween('sale_price', [$min, $max]);
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('slug', 'like', '%'.$q.'%')
                        ->orWhere('SKU', 'like', '%'.$q.'%');
                });
            })
            ->orderBy($column, $direction)
            ->paginate($size);

        return $this->success([
            'items' => collect($products->items())->map(fn ($p) => $this->productPayload($p))->values(),
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function productDetails($slugOrId)
    {
        $product = Product::with(['category', 'brand'])
            ->where(function ($query) use ($slugOrId) {
                $query->where('slug', $slugOrId)->orWhere('id', $slugOrId);
            })
            ->first();

        if (! $product) {
            return $this->error('Product not found', 404);
        }

        $related = Product::with(['category', 'brand'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(8)
            ->get()
            ->map(fn ($p) => $this->productPayload($p));

        return $this->success([
            'product' => $this->productPayload($product, true),
            'related' => $related,
        ]);
    }

    public function categories()
    {
        return $this->success(
            Category::orderBy('name')->get()->map(fn ($c) => $this->categoryPayload($c))
        );
    }

    public function brands()
    {
        return $this->success(
            Brand::orderBy('name')->get()->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'image' => $b->image ? asset('uploads/brands/'.$b->image) : null,
            ])
        );
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return $this->success([]);
        }

        $products = Product::query()
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', '%'.$q.'%')
                    ->orWhere('slug', 'like', '%'.$q.'%')
                    ->orWhere('SKU', 'like', '%'.$q.'%');
            })
            ->orderBy('name')
            ->take(10)
            ->get()
            ->map(fn ($p) => $this->productPayload($p));

        return $this->success($products);
    }

    private function productPayload(Product $product, bool $detailed = false): array
    {
        $payload = [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'regular_price' => (float) $product->regular_price,
            'sale_price' => $product->sale_price !== null && $product->sale_price !== '' ? (float) $product->sale_price : null,
            'SKU' => $product->SKU,
            'stock_status' => $product->stock_status,
            'featured' => (bool) $product->featured,
            'quantity' => (int) $product->quantity,
            'image' => $product->image ? asset('uploads/products/'.$product->image) : null,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
            ] : null,
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
            ] : null,
        ];

        if ($detailed) {
            $payload['short_description'] = $product->short_description;
            $payload['description'] = $product->description;
            $payload['images'] = $product->images
                ? collect(explode(',', $product->images))->filter()->map(fn ($img) => asset('uploads/products/'.$img))->values()
                : [];
        }

        return $payload;
    }

    private function categoryPayload(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'image' => $category->image ? asset('uploads/categories/'.$category->image) : null,
        ];
    }
}
