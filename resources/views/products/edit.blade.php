@extends('layouts.app')
@section('content')
<h4 class="mb-3">Edit {{ $product->name }}</h4>
<form method="POST" action="{{ route('products.update',$product) }}" enctype="multipart/form-data" class="card card-body">
  @csrf @method('PUT') @include('products._form')
</form>
@endsection
