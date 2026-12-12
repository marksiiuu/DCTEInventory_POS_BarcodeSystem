@extends('layouts.app')
@section('title', 'Edit ' . $bundle->name)
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title">Edit {{ $bundle->name }}</h4>
    <span class="page-subtitle">{{ $bundle->bundle_code }} · Update included components, pricing, or bundle status</span>
  </div>
  <a href="{{ route('bundles.show', $bundle) }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Details
  </a>
</div>

<form method="POST" action="{{ route('bundles.update', $bundle) }}" enctype="multipart/form-data">
  @csrf @method('PUT')
  @include('bundles._form')
</form>
@endsection
