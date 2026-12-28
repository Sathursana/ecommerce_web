@if(($q ?? '') === '')
  <ul>
    <li class="mb-14">
      <div class="body-title">Start typing to search</div>
    </li>
  </ul>
@else
  <ul class="mb-24">
    <li class="mb-14">
      <div class="body-title">Products</div>
    </li>
    <li class="mb-14">
      <div class="divider"></div>
    </li>
    <li>
      <ul>
        @forelse ($products as $product)
          <li class="product-item gap14 mb-10">
            <div class="image no-bg">
              <img src="{{ asset('uploads/products/th/'.$product->image) }}" alt="{{ $product->name }}">
            </div>
            <div class="flex items-center justify-between gap20 flex-grow">
              <div class="name">
                <a href="{{ route('admin.product.view', $product->id) }}" class="body-text">{{ $product->name }}</a>
              </div>
            </div>
          </li>
          @if (!$loop->last)
            <li class="mb-10">
              <div class="divider"></div>
            </li>
          @endif
        @empty
          <li class="mb-10">
            <div class="body-text">No products found</div>
          </li>
        @endforelse
      </ul>
    </li>
  </ul>

  <ul class="">
    <li class="mb-14">
      <div class="body-title">Orders</div>
    </li>
    <li class="mb-14">
      <div class="divider"></div>
    </li>
    <li>
      <ul>
        @forelse ($orders as $order)
          <li class="product-item gap14 mb-10">
            <div class="image no-bg">
              <img src="{{ asset('images/avatar/user-1.png') }}" alt="{{ $order->name }}">
            </div>
            <div class="flex items-center justify-between gap20 flex-grow">
              <div class="name">
                <a href="{{ route('admin.order.details', $order->id) }}" class="body-text">
                  #{{ $order->id }} — {{ $order->name }}
                </a>
              </div>
            </div>
          </li>
          @if (!$loop->last)
            <li class="mb-10">
              <div class="divider"></div>
            </li>
          @endif
        @empty
          <li class="mb-10">
            <div class="body-text">No orders found</div>
          </li>
        @endforelse
      </ul>
    </li>
  </ul>
@endif
