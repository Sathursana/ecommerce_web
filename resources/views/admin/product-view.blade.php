@extends('layouts.admin')

@section('content')
<div class="main-content-inner">
    <div class="main-content-wrap">
        <div class="flex items-center flex-wrap justify-between gap20 mb-27">
            <h3>Product Details</h3>
            <ul class="breadcrumbs flex items-center flex-wrap justify-start gap10">
                <li>
                    <a href="{{ route('admin.index') }}">
                        <div class="text-tiny">Dashboard</div>
                    </a>
                </li>
                <li>
                    <i class="icon-chevron-right"></i>
                </li>
                <li>
                    <a href="{{ route('admin.products') }}">
                        <div class="text-tiny">Products</div>
                    </a>
                </li>
                <li>
                    <i class="icon-chevron-right"></i>
                </li>
                <li>
                    <div class="text-tiny">View product</div>
                </li>
            </ul>
        </div>

        <div class="wg-box">
            <div class="flex items-center justify-between gap10 flex-wrap mb-20">
                <h4 class="body-title">{{ $product->name }}</h4>
                <div class="flex gap10">
                    <a class="tf-button style-1" href="{{ route('admin.product.edit', ['id' => $product->id]) }}">
                        <i class="icon-edit-3"></i> Edit
                    </a>
                    <a class="tf-button" href="{{ route('admin.products') }}">Back</a>
                </div>
            </div>

            <div class="cols gap22">
                <div class="image" style="width:180px;height:180px;border-radius:12px;overflow:hidden;background:#eff4f8;">
                    <img src="{{ asset('uploads/products/'.$product->image) }}" alt="{{ $product->name }}" style="width:100%;height:100%;object-fit:cover;">
                </div>
                <div class="flex-grow">
                    <table class="table table-bordered">
                        <tbody>
                            <tr>
                                <th style="width:180px;">Slug</th>
                                <td>{{ $product->slug }}</td>
                            </tr>
                            <tr>
                                <th>SKU</th>
                                <td>{{ $product->SKU }}</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td>{{ $product->category->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Brand</th>
                                <td>{{ $product->brand->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Regular Price</th>
                                <td>${{ $product->regular_price }}</td>
                            </tr>
                            <tr>
                                <th>Sale Price</th>
                                <td>${{ $product->sale_price }}</td>
                            </tr>
                            <tr>
                                <th>Stock</th>
                                <td>{{ $product->stock_status }}</td>
                            </tr>
                            <tr>
                                <th>Featured</th>
                                <td>{{ $product->featured ? 'Yes' : 'No' }}</td>
                            </tr>
                            <tr>
                                <th>Quantity</th>
                                <td>{{ $product->quantity }}</td>
                            </tr>
                            <tr>
                                <th>Short Description</th>
                                <td>{{ $product->short_description }}</td>
                            </tr>
                            <tr>
                                <th>Description</th>
                                <td>{{ $product->description }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if($product->images)
                <div class="mt-20">
                    <div class="body-title mb-10">Gallery Images</div>
                    <div class="flex flex-wrap gap10">
                        @foreach(explode(',', $product->images) as $galleryImage)
                            @if($galleryImage)
                                <div class="image" style="width:90px;height:90px;border-radius:10px;overflow:hidden;background:#eff4f8;">
                                    <img src="{{ asset('uploads/products/th/'.$galleryImage) }}" alt="gallery" style="width:100%;height:100%;object-fit:cover;">
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
