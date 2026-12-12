@extends('layouts.app')
@section('title', 'Add Product')
@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title">Product Registration</h4>
    <span class="page-subtitle">Choose Brand New or Pre-Owned / Trade-In and enter product details</span>
  </div>
  <a href="{{ ($defaultCondition ?? null) === 'pre_owned' ? route('pre-owned.index') : route('products.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>{{ ($defaultCondition ?? null) === 'pre_owned' ? 'Back to Pre-Owned' : 'Back to Inventory' }}
  </a>
</div>
<form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="card card-body">
  @csrf @include('products._form')
</form>
@endsection
