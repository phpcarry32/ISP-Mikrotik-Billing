@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 px-3 small" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger py-2 px-3 small" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
    </div>
@endif
<div class="alert alert-warning py-2 px-3 small" role="note">
    <i class="bi bi-info-circle-fill me-2"></i>{{ __('This system can test whether an OLT is reachable. Reading optical signals, rebooting, syncing and registering ONUs on the OLT are not supported yet. The values shown are the last stored records, not live readings.') }}
</div>
