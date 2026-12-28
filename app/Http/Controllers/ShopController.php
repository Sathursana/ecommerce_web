<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $size = $request->query('size') ?  $request->query('size') : 12;
        $o_column = "";
        $o_order = "";
        $order = $request->query('order') ? $request->query('order') : -1;
        $f_brands = $request->query('brands');
        $f_categories = $request->query('categories');
        $q = trim((string) $request->query('q', ''));
        $min_price = $request->query('min') ? (int) $request->query('min') : 1;
        $max_price = $request->query('max') ? (int) $request->query('max') : 100000;
        switch($order)
        {
            case 1: 
                $o_column='created_at';
                $o_order='DESC';
                break;
            case 2:
                $o_column='created_at';
                $o_order='ASC';
                break;
            case 3:
                $o_column='sale_price';
                $o_order='DESC';
                break;
            case 4: 
                $o_column='sale_price';
                $o_order='ASC';
                break;
            default:
                $o_column='id';
                $o_order='DESC';
        }
        $brands = Brand::withCount('products')->orderBy('name', 'ASC')->get();
        $categories = Category::orderBy('name','ASC')->get();

        $products = Product::where(function ($query) use ($f_brands) {
            $query->whereIn('brand_id', explode(',', (string) $f_brands))->orWhereRaw("'".(string) $f_brands."' = ''");
        })
        ->where(function ($query) use ($f_categories) {
            $query->whereIn('category_id', explode(',', (string) $f_categories))->orWhereRaw("'".(string) $f_categories."'=''");
        })
        ->where(function ($query) use ($min_price, $max_price) {
            $query->whereBetween('regular_price', [$min_price, $max_price])
                ->orWhereBetween('sale_price', [$min_price, $max_price]);
        })
        ->when($q !== '', function ($query) use ($q) {
            $query->where(function ($searchQuery) use ($q) {
                $searchQuery->where('name', 'like', '%'.$q.'%')
                    ->orWhere('slug', 'like', '%'.$q.'%')
                    ->orWhere('SKU', 'like', '%'.$q.'%')
                    ->orWhere('short_description', 'like', '%'.$q.'%');
            });
        })
            ->orderBy($o_column, $o_order)
            ->paginate($size);

        return view('shop', compact('products', 'size', 'order', 'brands', 'f_brands', 'categories', 'f_categories', 'min_price', 'max_price', 'q'));
    }

    public function product_details($product_slug)
    {
        $product = Product::with(['category', 'brand'])
            ->where(function ($query) use ($product_slug) {
                $query->where('slug', $product_slug)
                    ->orWhere('id', $product_slug);
            })
            ->firstOrFail();

        $rproducts = Product::with('category')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(8)
            ->get();

        return view('details', compact('product', 'rproducts'));
    }
}
