@extends('layouts.app')
@section('title', 'Profile')

@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title">My Profile</h4>
    <span class="page-subtitle">Manage your account details, password, and security settings</span>
  </div>
</div>

<div class="vstack gap-4" style="max-width: 720px;">
  <div class="card card-body p-4">
    @include('profile.partials.update-profile-information-form')
  </div>

  <div class="card card-body p-4">
    @include('profile.partials.update-password-form')
  </div>

  <div class="card card-body p-4 border-danger-subtle">
    @include('profile.partials.delete-user-form')
  </div>
</div>
@endsection
