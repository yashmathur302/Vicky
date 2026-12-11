
@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show {{ trim(($size ?? 'small') . ' ' . ($class ?? '')) }}" role="alert">
        <i class="fas fa-check-circle me-1" aria-hidden="true"></i> {{ session('success') }}
        <button type="button" class="btn-close"  
        data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('warning'))
    <div class="alert alert-warning alert-dismissible fade show {{ trim(($size ?? 'small') . ' ' . ($class ?? '')) }}" role="alert">
        <i class="fas fa-exclamation-triangle me-1" aria-hidden="true"></i> {{ session('warning') }}
        <button type="button"  class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('info'))
    <div class="alert alert-info alert-dismissible fade show {{ trim(($size ?? 'small') . ' ' . ($class ?? '')) }}" role="alert">
        <i class="fas fa-info-circle me-1" aria-hidden="true"></i> {{ session('info') }}
        <button  type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('error') || (isset($errors) && $errors->any()))
<div class="alert alert-danger alert-dismissible fade show {{ trim(($size ?? 'small') . ' ' . ($class ?? '')) }}" role="alert">
    @if (! empty($showAllErrors) && isset($errors) && $errors->any())
        @if (session('error'))
            <p  class="mb-1">
                 <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> {{ session('error') }}
            </p>
        @endif
        <ul class="mb-0 ps-3">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
        </ul>
    @else
        <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i> {{ session('error') ?: $errors->first() }}
    @endif
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif