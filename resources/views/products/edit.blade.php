@extends('layouts.app')
@section('title', 'Edit ' . $product->name)
@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title">Edit {{ $product->name }}</h4>
    <span class="page-subtitle">{{ $product->product_code }} · Update pricing, barcodes, picture, or details</span>
  </div>
  <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Details
  </a>
</div>
<form method="POST" action="{{ route('products.update',$product) }}" enctype="multipart/form-data" class="card card-body">
  @csrf @method('PUT') @include('products._form')
</form>
@endsection
