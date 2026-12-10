@extends('layouts.app')
@section('content')
<h4 class="mb-3">Add Product</h4>
<form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="card card-body">
  @csrf @include('products._form')
</form>
@endsection
