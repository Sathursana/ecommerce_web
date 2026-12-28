<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\Slide;
use App\Models\Transaction;
use App\Models\Order;
use App\Models\Coupon;
use App\Models\Contact;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Facades\DB;


class AdminController extends Controller
{
    public function index()
    {
        if (! Auth::user()->isAdmin()) {
            return redirect()->route('user.index');
        }

        $orders = Order::orderBy('created_at','DESC')->get()->take(10);
        $dashboardDates = DB::select("Select sum(total) As TotalAmount,
                                    sum(if(status='ordered',total,0)) As TotalOrderedAmount,
                                    sum(if(status='delivered',total,0)) As TotalDeliveredAmount,
                                    sum(if(status='canceled',total,0)) As TotalCanceledAmount,
                                    Count(*) As Total,
                                    sum(if(status='ordered',1,0)) As TotalOrdered,
                                    sum(if(status='delivered',1,0)) As TotalDelivered,
                                    sum(if(status='canceled',1,0)) As TotalCanceled
                                    From Orders
                                    ");

        $monthlyDates = DB::select("SELECT 
    M.id AS MonthNo,
    M.name AS MonthName,
    IFNULL(D.TotalAmount, 0) AS TotalAmount,
    IFNULL(D.TotalOrderedAmount, 0) AS TotalOrderedAmount,
    IFNULL(D.TotalDeliveredAmount, 0) AS TotalDeliveredAmount,
    IFNULL(D.TotalCanceledAmount, 0) AS TotalCanceledAmount FROM month_names M LEFT JOIN (
    SELECT 
        DATE_FORMAT(created_at, '%b') AS MonthName,
        MONTH(created_at) AS MonthNo,
        SUM(total) AS TotalAmount,
        SUM(IF(status = 'ordered', total, 0)) AS TotalOrderedAmount,
        SUM(IF(status = 'delivered', total, 0)) AS TotalDeliveredAmount,
        SUM(IF(status = 'canceled', total, 0)) AS TotalCanceledAmount FROM orders
    WHERE YEAR(created_at) = YEAR(NOW())
    GROUP BY 
        YEAR(created_at),
        MONTH(created_at),
        DATE_FORMAT(created_at, '%b')
) D ON D.MonthNo = M.id
ORDER BY M.id;");

    $AmountM = implode(',', collect($monthlyDates)->pluck('TotalAmount')->toArray());
    $OrderedAmountM = implode(',', collect($monthlyDates)->pluck('TotalOrderedAmount')->toArray());
    $DeliveredAmountM = implode(',', collect($monthlyDates)->pluck('TotalDeliveredAmount')->toArray());
    $CanceledAmountM = implode(',', collect($monthlyDates)->pluck('TotalCanceledAmount')->toArray());

    $TotalAmount = collect($monthlyDates)->sum('TotalAmount');
    $TotalOrderedAmount = collect($monthlyDates)->sum('TotalOrderedAmount');
    $TotalDeliveredAmount = collect($monthlyDates)->sum('TotalDeliveredAmount');
    $TotalCanceledAmount = collect($monthlyDates)->sum('TotalCanceledAmount');

        
    return view('admin.index',
    compact(
        'orders',
        'dashboardDates',
        'AmountM',
        'OrderedAmountM',
        'DeliveredAmountM',
        'CanceledAmountM',
        'TotalAmount',
        'TotalOrderedAmount',
        'TotalDeliveredAmount',
        'TotalCanceledAmount'
        )
    );
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', $request->query('name', '')));
        $products = collect();
        $orders = collect();

        if ($q !== '') {
            $products = Product::query()
                ->where(function ($query) use ($q) {
                    $query->where('name', 'like', '%'.$q.'%')
                        ->orWhere('slug', 'like', '%'.$q.'%')
                        ->orWhere('SKU', 'like', '%'.$q.'%');
                })
                ->orderBy('name')
                ->take(5)
                ->get();

            $orders = Order::query()
                ->where(function ($query) use ($q) {
                    $query->where('name', 'like', '%'.$q.'%')
                        ->orWhere('phone', 'like', '%'.$q.'%')
                        ->orWhere('id', 'like', '%'.$q.'%');
                })
                ->orderByDesc('created_at')
                ->take(5)
                ->get();
        }

        return view('admin.partials.search-result', compact('products', 'orders', 'q'));
    }

    public function brands(Request $request)
    {
        $q = trim((string) $request->query('name', ''));
        $brands = Brand::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('slug', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('id', 'ASC')
            ->paginate(10)
            ->withQueryString();

        return view('admin.brands', compact('brands'));
    }

    public function add_brand()
    {
        return view('admin.brand-add');
    }

    public function brand_store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:brands,slug',
            'image' => 'required|mimes:png,jpg,jpeg|max:10240',
        ]);

        $brand = new Brand();
        $brand->name = $request->name;
        $brand->slug = Str::slug($request->name);
        $image = $request->file('image');
        $file_name = Carbon::now()->timestamp.'.'.$image->extension();
        $this->GenerateBrandThumbailsImage($image, $file_name);
        $brand->image = $file_name;
        $brand->save();

        return redirect()->route('admin.brands')->with('status', 'Brand has been added successfully');
    }

    public function brand_edit($id)
    {
        $brand = Brand::findOrFail($id);
        return view('admin.brand-edit', compact('brand'));
    }

    public function brand_update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:brands,id',
            'name' => 'required',
            'slug' => 'required|unique:brands,slug,'.$request->id,
            'image' => 'nullable|mimes:png,jpg,jpeg|max:10240',
        ]);

        $brand = Brand::findOrFail($request->id);
        $brand->name = $request->name;
        $brand->slug = Str::slug($request->name);

        if ($request->hasFile('image')) {
            if ($brand->image && file_exists(public_path('uploads/brands/'.$brand->image))) {
                unlink(public_path('uploads/brands/'.$brand->image));
            }

            $image = $request->file('image');
            $file_name = Carbon::now()->timestamp.'.'.$image->extension();
            $this->GenerateBrandThumbailsImage($image, $file_name);
            $brand->image = $file_name;
        }

        $brand->save();

        return redirect()->route('admin.brands')->with('status', 'Brand has been updated successfully');
    }

    public function brand_delete($id)
    {
        $brand = Brand::findOrFail($id);

        if ($brand->image && file_exists(public_path('uploads/brands/'.$brand->image))) {
            unlink(public_path('uploads/brands/'.$brand->image));
        }

        $brand->delete();

        return redirect()->route('admin.brands')->with('status', 'Brand has been deleted successfully');
    }

    public function GenerateBrandThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/brands');

        if (! file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $img = Image::read($image->getRealPath());
        $img->cover(124, 124, 'top');
        $img->save($destinationPath.'/'.$imageName);
    }

    // categories
    public function categories(Request $request)
    {
        $q = trim((string) $request->query('name', ''));
        $categories = Category::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('slug', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('id', 'ASC')
            ->paginate(10)
            ->withQueryString();

        return view('admin.categories', compact('categories'));
    }

    public function category_add() 
    {
        return view('admin.category-add');
    }

    public function category_store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:categories,slug',
            'image' => 'required|image|mimes:jpg,jpeg,png|max:10240'
        ]);

        $category = new Category();
        $category->name = $request->name;
        $category->slug = Str::slug($request->name);
        $image= $request->file('image');
        $file_extension = $image->extension();
        $file_name = Carbon::now()->timestamp.'.'.$file_extension;
        $this->GenerateCategoryThumbailsImage($image,$file_name);
        $category->image = $file_name;
        $category->save();
        return redirect()->route('admin.categories')->with('status','Category has been added successfully!');
    }

      public function GenerateCategoryThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/categories');

        if (! file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $img = Image::read($image->getRealPath());
        $img->cover(124, 124, 'top');
        $img->save($destinationPath.'/'.$imageName);
    }

    public function category_edit($id)
    {
        $category = Category::find($id);
        return view('admin.category-edit',compact('category'));
    }

    public function category_update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:categories,id',
            'name' => 'required',
            'slug' => 'required|unique:categories,slug,'.$request->id,
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
        ]);

        $category = Category::findOrFail($request->id);
        $category->name = $request->name;
        $category->slug = Str::slug($request->name);

        if ($request->hasFile('image')) {
            if ($category->image && file_exists(public_path('uploads/categories/'.$category->image))) {
                unlink(public_path('uploads/categories/'.$category->image));
            }

            $image = $request->file('image');
            $file_name = Carbon::now()->timestamp.'.'.$image->extension();
            $this->GenerateCategoryThumbailsImage($image, $file_name);
            $category->image = $file_name;
        }

        $category->save();
        return redirect()->route('admin.categories')->with('status', 'Category has been updated successfully!');
    }

    public function category_delete($id)
    {
        $category = Category::findOrFail($id);

        if ($category->image && file_exists(public_path('uploads/categories/'.$category->image))) {
            unlink(public_path('uploads/categories/'.$category->image));
        }

        $category->delete();
        return redirect()->route('admin.categories')->with('status','Category has been deleted successfully');
    }

    public function products(Request $request)
    {
        $q = trim((string) $request->query('name', ''));
        $products = Product::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('slug', 'like', '%'.$q.'%')
                        ->orWhere('SKU', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('created_at', 'ASC')
            ->paginate(10)
            ->withQueryString();

        return view('admin.products', compact('products'));
    }

    public function product_add()
    {
        $categories = Category::select('id','name')->orderBy('name')->get();
        $brands = Brand::select('id','name')->orderBy('name')->get();
        return view('admin.product-add',compact('categories','brands'));
    }

    public function product_store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'slug' => 'required|unique:products,slug',
            'short_description' => 'required',
            'description' => 'required',
            'regular_price' => 'required',
            'sale_price' => 'required',
            'SKU' => 'required',
            'stock_status' => 'required',
            'featured' => 'required',
            'quantity' => 'required',
            'image' => 'required|mimes:png,jpg,jpeg|max:10240',
            'category_id' => 'required',
            'brand_id' => 'required',
        ]);

        $product = new Product();
        $product->name = $request->name;
        $product->slug = Str::slug($request->name);
        $product->short_description = $request->short_description;
        $product->description = $request->description;
        $product->regular_price = $request->regular_price;
        $product->sale_price = $request->sale_price;
        $product->SKU = $request->SKU;
        $product->stock_status = $request->stock_status;
        $product->featured = $request->featured;
        $product->quantity = $request->quantity;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;

        $current_timestamp = Carbon::now()->timestamp;

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = $current_timestamp.'.'.$image->extension();
            $this->GenerateProductThumbailsImage($image, $imageName);
            $product->image = $imageName;
        }

        $gallery_arr = [];
        $counter = 1;

        if ($request->hasFile('images')) {
            $allowedfileExtension = ['jpg', 'png', 'jpeg'];
            $files = $request->file('images');
            foreach ($files as $file) {
                $gextension = $file->getClientOriginalExtension();
                if (in_array($gextension, $allowedfileExtension)) {
                    $gfileName = $current_timestamp.'-'.$counter.'.'.$gextension;
                    $this->GenerateProductThumbailsImage($file, $gfileName);
                    $gallery_arr[] = $gfileName;
                    $counter = $counter + 1;
                }
            }
        }

        $product->images = implode(',', $gallery_arr);
        $product->save();

        return redirect()->route('admin.products')->with('status', 'Product has been added successfully!');
    }

    public function GenerateProductThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/products');
        $destinationPathThumbnail = public_path('uploads/products/th');

        if (! file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        if (! file_exists($destinationPathThumbnail)) {
            mkdir($destinationPathThumbnail, 0755, true);
        }

        $img = Image::read($image->getRealPath());
        $img->cover(540, 689, 'top');
        $img->save($destinationPath.'/'.$imageName);

        $img = Image::read($image->getRealPath());
        $img->cover(104, 104, 'top');
        $img->save($destinationPathThumbnail.'/'.$imageName);
    }

    public function product_view($id)
    {
        $product = Product::with(['category', 'brand'])->findOrFail($id);

        return view('admin.product-view', compact('product'));
    }

    public function product_edit($id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands = Brand::select('id', 'name')->orderBy('name')->get();

        return view('admin.product-edit', compact('product', 'categories', 'brands'));
    }

    public function product_update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:products,id',
            'name' => 'required',
            'slug' => 'required|unique:products,slug,'.$request->id,
            'short_description' => 'required',
            'description' => 'required',
            'regular_price' => 'required',
            'sale_price' => 'required',
            'SKU' => 'required',
            'stock_status' => 'required',
            'featured' => 'required',
            'quantity' => 'required',
            'image' => 'nullable|mimes:png,jpg,jpeg|max:10240',
            'category_id' => 'required',
            'brand_id' => 'required',
        ]);

        $product = Product::findOrFail($request->id);
        $product->name = $request->name;
        $product->slug = Str::slug($request->name);
        $product->short_description = $request->short_description;
        $product->description = $request->description;
        $product->regular_price = $request->regular_price;
        $product->sale_price = $request->sale_price;
        $product->SKU = $request->SKU;
        $product->stock_status = $request->stock_status;
        $product->featured = $request->featured;
        $product->quantity = $request->quantity;
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;

        $current_timestamp = Carbon::now()->timestamp;

        if ($request->hasFile('image')) {
            if ($product->image) {
                if (file_exists(public_path('uploads/products/'.$product->image))) {
                    unlink(public_path('uploads/products/'.$product->image));
                }
                if (file_exists(public_path('uploads/products/th/'.$product->image))) {
                    unlink(public_path('uploads/products/th/'.$product->image));
                }
            }

            $image = $request->file('image');
            $imageName = $current_timestamp.'.'.$image->extension();
            $this->GenerateProductThumbailsImage($image, $imageName);
            $product->image = $imageName;
        }

        if ($request->hasFile('images')) {
            if ($product->images) {
                foreach (explode(',', $product->images) as $oldGalleryImage) {
                    if ($oldGalleryImage && file_exists(public_path('uploads/products/'.$oldGalleryImage))) {
                        unlink(public_path('uploads/products/'.$oldGalleryImage));
                    }
                    if ($oldGalleryImage && file_exists(public_path('uploads/products/th/'.$oldGalleryImage))) {
                        unlink(public_path('uploads/products/th/'.$oldGalleryImage));
                    }
                }
            }

            $gallery_arr = [];
            $counter = 1;
            $allowedfileExtension = ['jpg', 'png', 'jpeg'];
            $files = $request->file('images');

            foreach ($files as $file) {
                $gextension = $file->getClientOriginalExtension();
                if (in_array($gextension, $allowedfileExtension)) {
                    $gfileName = $current_timestamp.'-'.$counter.'.'.$gextension;
                    $this->GenerateProductThumbailsImage($file, $gfileName);
                    $gallery_arr[] = $gfileName;
                    $counter = $counter + 1;
                }
            }

            $product->images = implode(',', $gallery_arr);
        }

        $product->save();
        return redirect()->route('admin.products')->with('status', 'Product has been updated successfully!');
    }

    public function product_delete($id)
    {
        $product = Product::findOrFail($id);

        if ($product->image) {
            if (file_exists(public_path('uploads/products/'.$product->image))) {
                unlink(public_path('uploads/products/'.$product->image));
            }
            if (file_exists(public_path('uploads/products/th/'.$product->image))) {
                unlink(public_path('uploads/products/th/'.$product->image));
            }
        }

        if ($product->images) {
            foreach (explode(',', $product->images) as $galleryImage) {
                if ($galleryImage && file_exists(public_path('uploads/products/'.$galleryImage))) {
                    unlink(public_path('uploads/products/'.$galleryImage));
                }
                if ($galleryImage && file_exists(public_path('uploads/products/th/'.$galleryImage))) {
                    unlink(public_path('uploads/products/th/'.$galleryImage));
                }
            }
        }

        $product->delete();
        return redirect()->route('admin.products')->with('status', 'Product has been deleted successfully!');
    }

    public function coupons(Request $request)
    {
        $q = trim((string) $request->query('name', ''));
        $coupons = Coupon::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where('code', 'like', '%'.$q.'%');
            })
            ->orderBy('expiry_date', 'DESC')
            ->paginate(12)
            ->withQueryString();

        return view('admin.coupons', compact('coupons'));
    }

    public function coupon_add()
    {
        return view('admin.coupon-add');
    }

    public function coupon_store(Request $request)
    {
        $request->validate([
            'code' => 'required',
            'type' => 'required',
            'value' => 'required|numeric',
            'cart_value' => 'required|numeric',
            'expiry_date' => 'required|date',
        ]);

        $coupon = new Coupon();
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->save();

        return redirect()->route('admin.coupons')->with('status','Coupon has been the added sucessfully!');
    }

    public function coupon_edit($id)
    {
        $coupon = Coupon::find($id);
        return view('admin.coupon-edit',compact('coupon'));
    }

    public function coupon_update(Request $request)
    {
       $request->validate([
        'code' => 'required',
        'type' => 'required',
        'value' => 'required|numeric',
        'cart_value' => 'required|numeric',
        'expiry_date' => 'required|date'
       ]);

       $coupon = Coupon::find($request->id);
       $coupon->code = $request->code;
       $coupon->type = $request->type;
       $coupon->value = $request->value;
       $coupon->cart_value = $request->cart_value;
       $coupon->expiry_date = $request->expiry_date;
       $coupon->save();

       return redirect()->route('admin.coupons')->with('status','Coupon has been updated successfully');
    }

    public function coupon_delete($id)
    {
        $coupon = Coupon::find($id);
        $coupon->delete();
        return redirect()->route('admin.coupons')->with('status', 'Coupon has been deleted successfully!');
    }

    public function orders(Request $request)
    {
        $q = trim((string) $request->query('name', ''));
        $orders = Order::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('phone', 'like', '%'.$q.'%')
                        ->orWhere('id', 'like', '%'.$q.'%')
                        ->orWhere('status', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('created_at', 'DESC')
            ->paginate(12)
            ->withQueryString();

        return view('admin.orders', compact('orders'));
    }

    public function order_details($order_id)
    {
        $order = Order::findOrFail($order_id);
        $orderItems = OrderItem::where('order_id', $order_id)
            ->orderBy('id')
            ->paginate(12);
        $transaction = Transaction::where('order_id', $order_id)->first();

        return view('admin.order-details', compact('order', 'orderItems', 'transaction'));
    }

    public function update_order_status(Request $request)
    {
       $order = Order::find($request->order_id);
       $order->status = $request->order_status;
       if($request->order_status == 'delivered')
        {
            $order->delivered_date = Carbon::now();
        }
        elseif($request->order_status == 'canceled')
        {
            $order->canceled_date = Carbon::now();    
        }
        $order->save();

        if($request->order_status == 'delivered')
            {
                $transaction = Transaction::where('order_id',$request->order_id)->first();
                $transaction->status = 'approved';
                $transaction->save();

            }
            return back()->with("status","Status changed successfully!");

    }

    public function slides(Request $request)
    {
        $q = trim((string) $request->query('name', ''));
        $slides = Slide::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('title', 'like', '%'.$q.'%')
                        ->orWhere('tagline', 'like', '%'.$q.'%')
                        ->orWhere('subtitle', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('id', 'DESC')
            ->paginate(12)
            ->withQueryString();

        return view('admin.slides', compact('slides'));
    }

    public function slide_add()
    {
        return view('admin.slide-add');
    }

    public function slide_store(Request $request)
    {
        $request->validate([
            'tagline' => 'required',
            'title' => 'required',
            'subtitle' => 'required',
            'link' => 'required',
            'status' => 'required|in:0,1',
            'image' => 'required|mimes:png,jpg,jpeg|max:10240',
        ]);

        $slide = new Slide();
        $slide->tagline = $request->tagline;
        $slide->title = $request->title;
        $slide->subtitle = $request->subtitle;
        $slide->link = $request->link;
        $slide->status = $request->status;

        $image = $request->file('image');
        $file_name = Carbon::now()->timestamp.'.'.$image->extension();
        $this->GenerateSlideThumbailsImage($image, $file_name);
        $slide->image = $file_name;
        $slide->save();

        return redirect()->route('admin.slides')->with('status', 'Slide added successfully!');
    }

    public function slide_edit($id)
    {
        $slide = Slide::findOrFail($id);

        return view('admin.slide-edit', compact('slide'));
    }

    public function slide_update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:slides,id',
            'tagline' => 'required',
            'title' => 'required',
            'subtitle' => 'required',
            'link' => 'required',
            'status' => 'required|in:0,1',
            'image' => 'nullable|mimes:png,jpg,jpeg|max:10240',
        ]);

        $slide = Slide::findOrFail($request->id);
        $slide->tagline = $request->tagline;
        $slide->title = $request->title;
        $slide->subtitle = $request->subtitle;
        $slide->link = $request->link;
        $slide->status = $request->status;

        if ($request->hasFile('image')) {
            if ($slide->image) {
                if (file_exists(public_path('uploads/slides/'.$slide->image))) {
                    unlink(public_path('uploads/slides/'.$slide->image));
                }
                if (file_exists(public_path('uploads/slides/th/'.$slide->image))) {
                    unlink(public_path('uploads/slides/th/'.$slide->image));
                }
            }

            $image = $request->file('image');
            $file_name = Carbon::now()->timestamp.'.'.$image->extension();
            $this->GenerateSlideThumbailsImage($image, $file_name);
            $slide->image = $file_name;
        }

        $slide->save();

        return redirect()->route('admin.slides')->with('status', 'Slide updated successfully!');
    }

    public function slide_delete($id)
    {
        $slide = Slide::findOrFail($id);

        if ($slide->image) {
            if (file_exists(public_path('uploads/slides/'.$slide->image))) {
                unlink(public_path('uploads/slides/'.$slide->image));
            }
            if (file_exists(public_path('uploads/slides/th/'.$slide->image))) {
                unlink(public_path('uploads/slides/th/'.$slide->image));
            }
        }

        $slide->delete();

        return redirect()->route('admin.slides')->with('status', 'Slide deleted successfully!');
    }

    public function GenerateSlideThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/slides');
        $destinationPathThumbnail = public_path('uploads/slides/th');

        if (! file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        if (! file_exists($destinationPathThumbnail)) {
            mkdir($destinationPathThumbnail, 0755, true);
        }

        $img = Image::read($image->getRealPath());
        $img->cover(400, 690, 'top');
        $img->save($destinationPath.'/'.$imageName);

        $img = Image::read($image->getRealPath());
        $img->cover(400, 690, 'top');
        $img->save($destinationPathThumbnail.'/'.$imageName);
    }

    public function contacts(Request $request)
    {
        $q = trim((string) $request->query('name', ''));
        $contacts = Contact::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%')
                        ->orWhere('phone', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('created_at', 'DESC')
            ->paginate(12)
            ->withQueryString();

        return view('admin.contacts', compact('contacts'));
    }

    public function contact_details($id)
    {
        $contact = Contact::findOrFail($id);

        return view('admin.contact-details', compact('contact'));
    }

    public function contact_delete($id)
    {
        $contact = Contact::findOrFail($id);
        $contact->delete();

        return redirect()->route('admin.contacts')->with('status', 'Contact message deleted successfully!');
    }
}

