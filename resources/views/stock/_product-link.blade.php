@if($product->trashed())
  <span class="text-muted">{{ $product->name }} (deleted)</span>
@else
  <a href="{{ route('products.show', $product) }}" class="text-decoration-none fw-semibold">{{ $product->name }}</a>
@endif
