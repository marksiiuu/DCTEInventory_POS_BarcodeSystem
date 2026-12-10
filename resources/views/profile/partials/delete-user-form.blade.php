<section>
  <h5 class="fw-bold text-danger mb-1">{{ __('Delete Account') }}</h5>
  <p class="text-muted small mb-3">
    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
  </p>

  <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#confirmUserDeletionModal">
    {{ __('Delete Account') }}
  </button>

  <div class="modal fade" id="confirmUserDeletionModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" action="{{ route('profile.destroy') }}" class="modal-content">
        @csrf
        @method('delete')
        <div class="modal-header">
          <h6 class="modal-title fw-bold text-danger">{{ __('Are you sure you want to delete your account?') }}</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="small text-muted mb-3">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
          </p>
          <label for="delete_account_password" class="form-label small fw-semibold">{{ __('Password') }}</label>
          <input id="delete_account_password" name="password" type="password" class="form-control @if($errors->userDeletion->has('password')) is-invalid @endif" placeholder="{{ __('Password') }}" required>
          @if($errors->userDeletion->has('password'))
            <div class="invalid-feedback">{{ $errors->userDeletion->first('password') }}</div>
          @endif
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn btn-danger">{{ __('Delete Account') }}</button>
        </div>
      </form>
    </div>
  </div>

  @if($errors->userDeletion->isNotEmpty())
    @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        if (window.bootstrap) {
          new window.bootstrap.Modal(document.getElementById('confirmUserDeletionModal')).show();
        }
      });
    </script>
    @endpush
  @endif
</section>
