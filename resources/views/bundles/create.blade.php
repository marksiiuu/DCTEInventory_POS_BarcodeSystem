@extends('layouts.app')
@section('title', 'Create PC Bundle')
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title">Create PC Bundle</h4>
    <span class="page-subtitle">Combine inventory components into a bundle whose stock tracks live parts availability</span>
  </div>
  <a href="{{ route('bundles.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to PC Bundles
  </a>
</div>

<form method="POST" action="{{ route('bundles.store') }}" enctype="multipart/form-data">
  @csrf
  @include('bundles._form')
</form>
@endsection
