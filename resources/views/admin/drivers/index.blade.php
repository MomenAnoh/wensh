@extends('admin.layout')

@section('page', 'users')
@section('title', __('admin.drivers_title'))

@section('content')
    <main id="main-content" class="admin-main">
        <div class="container-fluid p-4 p-lg-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
                <div>
                    <h1 class="h3 mb-1">{{ __('admin.drivers') }}</h1>
                    <p class="text-muted mb-0">{{ __('admin.drivers_description') }}</p>
                </div>
                <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-right me-2"></i>{{ __('admin.dashboard') }}</a>
            </div>

            @if(session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="card">
                <div class="card-header d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                    <div><h2 class="h5 card-title mb-1">{{ __('admin.driver_applications') }}</h2><small class="text-muted">{{ __('admin.registered_accounts', ['count' => number_format($drivers->total())]) }}</small></div>
                    <nav class="d-flex flex-wrap gap-2">
                        @foreach(['' => __('admin.all'), 'pending' => __('admin.status.pending'), 'approved' => __('admin.status.approved'), 'rejected' => __('admin.status.rejected')] as $key => $label)
                            <a href="{{ route('admin.drivers.index', $key ? ['status' => $key] : []) }}" class="btn btn-sm {{ $status === ($key ?: null) ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>{{ __('admin.driver') }}</th><th>{{ __('admin.plate') }}</th><th>{{ __('admin.coverage') }}</th><th>{{ __('admin.documents') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('admin.registered') }}</th><th>{{ __('admin.review') }}</th></tr></thead>
                        <tbody>
                            @forelse($drivers as $driver)
                                @php($badge = ['pending' => 'text-bg-warning', 'approved' => 'text-bg-success', 'rejected' => 'text-bg-danger'][$driver->verification_status] ?? 'text-bg-secondary')
                                <tr>
                                    <td><div class="d-flex align-items-center gap-2"><img class="rounded-circle" width="40" height="40" src="{{ $driver->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($driver->photo) : asset('metis/assets/images/avatar-placeholder.svg') }}" alt=""><div><strong>{{ $driver->full_name }}</strong><br><small class="text-muted" dir="ltr">{{ $driver->phone_code }} {{ $driver->phone }}</small></div></div></td>
                                    <td>{{ $driver->truck_plate_number ?: '—' }}</td>
                                    <td>{{ __('admin.coverage_unit', ['count' => $driver->coverage_radius_km]) }}</td>
                                    <td><div class="d-flex flex-wrap gap-2">@if($driver->lisence_image)<a target="_blank" rel="noopener" href="{{ route('admin.drivers.documents', [$driver, 'license']) }}">{{ __('admin.license') }}</a>@endif @if($driver->truck_image)<a target="_blank" rel="noopener" href="{{ route('admin.drivers.documents', [$driver, 'truck']) }}">{{ __('admin.truck') }}</a>@endif</div></td>
                                    <td><span class="badge {{ $badge }}">{{ __('admin.status.'.$driver->verification_status) }}</span>@if($driver->rejection_reason)<div class="small text-danger mt-1">{{ $driver->rejection_reason }}</div>@endif</td>
                                    <td>{{ $driver->created_at->format('Y-m-d') }}</td>
                                    <td>
                                        @if($driver->verification_status !== 'approved')
                                            <form method="POST" action="{{ route('admin.drivers.approve', $driver) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success">{{ __('admin.approve') }}</button></form>
                                        @else
                                            <span class="text-muted small">{{ __('admin.reviewed') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-5">{{ __('admin.no_matching_drivers') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($drivers->hasPages())<div class="card-footer">{{ $drivers->onEachSide(1)->links('admin.partials.pagination') }}</div>@endif
            </div>
        </div>
    </main>
@endsection
