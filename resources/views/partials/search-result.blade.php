<div class="search-result">
  @forelse ($products as $product)
    <a
      href="{{ route('shop.product.details', ['product_slug' => $product->slug]) }}"
      class="search-result__item d-flex align-items-center text-decoration-none text-body mb-3"
    >
      <img
        loading="lazy"
        src="{{ asset('uploads/products/th/'.$product->image) }}"
        width="70"
        height="90"
        alt="{{ $product->name }}"
        class="search-result__img me-3 flex-shrink-0"
        style="object-fit: cover;"
      >
      <span class="search-result__name">{{ $product->name }}</span>
    </a>
  @empty
    <p class="text-secondary mb-0">
      @if(($q ?? '') !== '')
        No products found for "{{ $q }}"
      @else
        Start typing to search products
      @endif
    </p>
  @endforelse
</div>
