@extends('admin.layout')

@section('title', __('admin.dashboard_title'))

@section('content')
<main id="main-content" class="admin-main">
            <div class="container-fluid p-4 p-lg-4">
                @if(session('status'))
                    <div class="alert alert-success" role="alert">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <!-- Page Header -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
                    <div>
                        <h1 class="h3 mb-0">{{ __('admin.dashboard') }}</h1>
                        <p class="text-muted mb-0">{{ __('admin.page_title') }}</p>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <button type="button" class="btn btn-primary" onclick="window.location.href='{{ route('admin.drivers.index') }}'" aria-label="{{ __('admin.review_drivers') }}">
                            <i class="bi bi-plus-lg me-2" aria-hidden="true"></i>
                            <span class="d-none d-sm-inline">{{ __('admin.review_drivers') }}</span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary"
                                data-bs-toggle="tooltip"
                                title="{{ __('admin.refresh_data') }}">
                            <i class="bi bi-arrow-clockwise icon-hover"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary d-none d-sm-inline-block"
                                data-bs-toggle="tooltip"
                                title="{{ __('admin.export_data') }}">
                            <i class="bi bi-download icon-hover"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary d-none d-sm-inline-block"
                                data-bs-toggle="tooltip"
                                title="{{ __('admin.settings') }}">
                            <i class="bi bi-gear icon-hover"></i>
                        </button>
                    </div>
                </div>

                <!-- Stats Cards with Alpine.js -->
                <div class="row g-3 g-lg-4 mb-4">
                    <div class="col-sm-6 col-xl-3" x-data="statsCounter({{ $stats['users'] }}, 0)">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                                            <i class="bi bi-people"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="h6 mb-0 text-muted">{{ __('admin.stats.users') }}</p>
                                        <div class="h3 mb-0" aria-live="polite" data-stat-value><span x-text="value.toLocaleString()">{{ number_format($stats['users']) }}</span></div>
                                        <small class="text-success-emphasis">
                                            <i class="bi bi-arrow-up"></i> +12.5%
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="stats-icon bg-success bg-opacity-10 text-success">
                                            <i class="bi bi-graph-up"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="h6 mb-0 text-muted">{{ __('admin.stats.drivers') }}</p>
                                        <h3 class="mb-0">{{ number_format($stats['drivers']) }}</h3>
                                        <small class="text-success-emphasis">
                                            <i class="bi bi-arrow-up"></i> +8.2%
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                                            <i class="bi bi-bag-check"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="h6 mb-0 text-muted">{{ __('admin.stats.orders') }}</p>
                                        <h3 class="mb-0">{{ number_format($stats['orders']) }}</h3>
                                        <small class="text-danger-emphasis">
                                            <i class="bi bi-arrow-down"></i> -2.1%
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <div class="card stats-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-shrink-0">
                                        <div class="stats-icon bg-info bg-opacity-10 text-info">
                                            <i class="bi bi-clock-history"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <p class="h6 mb-0 text-muted">{{ __('admin.stats.pending') }}</p>
                                        <h3 class="mb-0">{{ number_format($stats['pendingDrivers']) }}</h3>
                                        <small class="text-success-emphasis">
                                            <i class="bi bi-arrow-up"></i> +5.4%
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div><h2 class="h5 card-title mb-0">{{ __('admin.application_review') }}</h2><small class="text-muted">{{ __('admin.review_hint') }}</small></div>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.drivers.index', ['status' => 'pending']) }}">{{ __('admin.all_applications') }}</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>{{ __('admin.driver') }}</th><th>{{ __('admin.plate') }}</th><th>{{ __('admin.coverage') }}</th><th>{{ __('admin.documents') }}</th><th>{{ __('admin.submitted') }}</th><th>{{ __('admin.review') }}</th></tr></thead>
                            <tbody>
                                @forelse($pendingDrivers as $driver)
                                    <tr>
                                        <td><div class="d-flex align-items-center gap-2"><img class="rounded-circle" width="38" height="38" src="{{ $driver->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($driver->photo) : asset('metis/assets/images/avatar-placeholder.svg') }}" alt=""><div><strong>{{ $driver->full_name }}</strong><br><small class="text-muted" dir="ltr">{{ $driver->phone_code }} {{ $driver->phone }}</small></div></div></td>
                                        <td>{{ $driver->truck_plate_number ?: '—' }}</td><td>{{ __('admin.coverage_unit', ['count' => $driver->coverage_radius_km]) }}</td>
                                        <td><div class="d-flex gap-2">@if($driver->lisence_image)<a target="_blank" rel="noopener" href="{{ route('admin.drivers.documents', [$driver, 'license']) }}">{{ __('admin.license') }}</a>@endif @if($driver->truck_image)<a target="_blank" rel="noopener" href="{{ route('admin.drivers.documents', [$driver, 'truck']) }}">{{ __('admin.truck') }}</a>@endif</div></td>
                                        <td>{{ $driver->created_at->format('Y-m-d') }}</td>
                                        <td><div class="d-flex gap-2"><form method="POST" action="{{ route('admin.drivers.approve', $driver) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-success">{{ __('admin.approve') }}</button></form><details><summary class="btn btn-sm btn-outline-danger">{{ __('admin.reject') }}</summary><form method="POST" action="{{ route('admin.drivers.reject', $driver) }}" class="mt-2"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="PATCH"><input name="rejection_reason" class="form-control form-control-sm mb-2" placeholder="{{ __('admin.reject_reason_placeholder') }}" required maxlength="2000"><button class="btn btn-sm btn-danger w-100">{{ __('admin.confirm_rejection') }}</button></form></details></div></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('admin.no_pending_drivers') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Chart Section -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h2 class="h5 card-title mb-0">{{ __('admin.revenue_overview') }}</h2>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-primary active" data-chart-period="7d">{{ __('admin.period.7d') }}</button>
                                    <button type="button" class="btn btn-outline-primary" data-chart-period="30d">{{ __('admin.period.30d') }}</button>
                                    <button type="button" class="btn btn-outline-primary" data-chart-period="90d">{{ __('admin.period.90d') }}</button>
                                    <button type="button" class="btn btn-outline-primary" data-chart-period="1y">{{ __('admin.period.1y') }}</button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="revenueChart" style="min-height: 320px;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- card-fill-row makes this panel take its height from the chart
                             beside it instead of from its own content, so the two columns
                             stay level and the feed scrolls past the fold. -->
                        <div class="card card-fill-row">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0">{{ __('admin.recent_activity') }}</h2>
                            </div>
                            <div class="card-body">
                                <div class="activity-feed">
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-person-plus"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.user_registered') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_user_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-bag-check"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_order_completed') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_order_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-box-arrow-in-right"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_sign_in') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_sign_in_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_report') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_report_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-currency-dollar"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_payment') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_payment_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-exclamation-triangle"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_maintenance') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_maintenance_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-box"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_stock') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_stock_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item">
                                        <div class="activity-icon">
                                            <i class="bi bi-shield-check"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_security') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_security_detail') }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Charts Row -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0">{{ __('admin.user_growth') }}</h2>
                            </div>
                            <div class="card-body">
                                <div id="userGrowthChart" style="min-height: 280px;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0">{{ __('admin.order_distribution') }}</h2>
                            </div>
                            <div class="card-body">
                                <div id="orderStatusChart" style="min-height: 280px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New Widgets Row -->
                <div class="row g-4 mb-4">
                    <!-- Recent Orders -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0">{{ __('admin.recent_orders') }}</h2>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>{{ __('admin.order_id') }}</th>
                                                <th>{{ __('admin.customer') }}</th>
                                                <th>{{ __('admin.amount') }}</th>
                                                <th>{{ __('admin.status_label') }}</th>
                                                <th>{{ __('admin.date') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody id="recent-orders-table">
                                            <!-- Orders will be injected here by dashboard.js -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Storage Status -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0">{{ __('admin.storage_status') }}</h2>
                            </div>
                            <div class="card-body">
                                <div id="storageStatusChart"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sales by Location -->
                <div class="row g-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0">{{ __('admin.sales_location') }}</h2>
                            </div>
                            <div class="card-body">
                                <div id="salesByLocationChart" style="min-height: 400px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
@endsection
