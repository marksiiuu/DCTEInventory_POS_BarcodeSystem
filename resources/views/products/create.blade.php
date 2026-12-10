@extends('layouts.app')
@section('title', 'Add Product')
@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title">Product Registration</h4>
    <span class="page-subtitle">Add a new product, picture, barcodes, and opening stock</span>
  </div>
  <a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Inventory
  </a>
</div>
<form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="card card-body">
  @csrf @include('products._form')
</form>
@endsection
