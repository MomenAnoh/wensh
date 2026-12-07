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
                <!-- Page header -->
                <section class="wensh-page-header d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 mb-4 animate-in" style="--i: 0">
                    <div>
                        <span class="page-date">{{ now()->translatedFormat('l، j F Y') }}</span>
                        <h1>{{ __('admin.hero.welcome', ['name' => auth('admin')->user()->name]) }}</h1>
                        <p class="page-summary">
                            @if($stats['pendingDrivers'] > 0)
                                {{ __('admin.hero.pending', ['count' => $stats['pendingDrivers']]) }}
                            @else
                                {{ __('admin.hero.all_clear') }}
                            @endif
                        </p>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="{{ route('admin.drivers.index', ['status' => 'pending']) }}" class="btn btn-primary">
                            <i class="bi bi-person-check-fill me-2" aria-hidden="true"></i>{{ __('admin.review_drivers') }}
                        </a>
                        <button type="button" class="btn btn-light-outline btn-icon" onclick="window.location.reload()" data-bs-toggle="tooltip" title="{{ __('admin.refresh_data') }}" aria-label="{{ __('admin.refresh_data') }}">
                            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                        </button>
                        <a href="{{ route('admin.settings.index') }}" class="btn btn-light-outline btn-icon" data-bs-toggle="tooltip" title="{{ __('admin.app_settings.title') }}" aria-label="{{ __('admin.app_settings.title') }}">
                            <i class="bi bi-gear" aria-hidden="true"></i>
                        </a>
                    </div>
                </section>

                <!-- Stats -->
                <div class="row g-3 g-lg-4 mb-4">
                    @foreach([
                        ['key' => 'users', 'value' => $stats['users'], 'icon' => 'bi-people-fill', 'tone' => '', 'meta' => __('admin.stats_meta.users'), 'meta_icon' => 'bi-emoji-smile', 'url' => null],
                        ['key' => 'drivers', 'value' => $stats['drivers'], 'icon' => 'bi-truck', 'tone' => '', 'meta' => __('admin.stats_meta.drivers', ['count' => number_format($stats['approvedDrivers'])]), 'meta_icon' => 'bi-check-circle-fill', 'url' => route('admin.drivers.index', ['status' => 'approved'])],
                        ['key' => 'orders', 'value' => $stats['orders'], 'icon' => 'bi-bag-check', 'tone' => 'stat-orange', 'meta' => __('admin.stats_meta.orders'), 'meta_icon' => 'bi-graph-up-arrow', 'url' => null],
                        ['key' => 'pending', 'value' => $stats['pendingDrivers'], 'icon' => 'bi-hourglass-split', 'tone' => 'stat-orange', 'meta' => $stats['pendingDrivers'] > 0 ? __('admin.stats_meta.pending') : __('admin.stats_meta.pending_clear'), 'meta_icon' => null, 'url' => route('admin.drivers.index', ['status' => 'pending'])],
                    ] as $index => $stat)
                        <div class="col-sm-6 col-xl-3 animate-in" style="--i: {{ $index + 1 }}">
                            <div class="card wensh-stat {{ $stat['tone'] }}" x-data="countUp({{ $stat['value'] }})">
                                <div class="card-body">
                                    <div class="d-flex align-items-start justify-content-between gap-3">
                                        <div>
                                            <p class="stat-label">{{ __('admin.stats.'.$stat['key']) }}</p>
                                            <div class="stat-value" aria-live="polite"><span x-text="formatted">{{ number_format($stat['value']) }}</span></div>
                                        </div>
                                        <div class="stat-icon flex-shrink-0" aria-hidden="true"><i class="bi {{ $stat['icon'] }}"></i></div>
                                    </div>
                                    @if($stat['url'])
                                        <a href="{{ $stat['url'] }}" class="stat-meta">
                                    @else
                                        <span class="stat-meta">
                                    @endif
                                        @if($stat['key'] === 'pending' && $stat['value'] > 0)
                                            <span class="status-dot" aria-hidden="true"></span>
                                        @elseif($stat['meta_icon'])
                                            <i class="bi {{ $stat['meta_icon'] }}" aria-hidden="true"></i>
                                        @else
                                            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                        @endif
                                        {{ $stat['meta'] }}
                                    @if($stat['url'])
                                        </a>
                                    @else
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>


                <div class="card mb-4 animate-in" style="--i: 5">
                    <div class="card-header d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-person-check-fill"></i></span>{{ __('admin.application_review') }}</h2>
                            <small class="text-muted">{{ __('admin.review_hint') }}</small>
                        </div>
                        <a class="btn btn-sm btn-outline-primary flex-shrink-0" href="{{ route('admin.drivers.index', ['status' => 'pending']) }}">{{ __('admin.all_applications') }}</a>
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
                                    <tr><td colspan="6"><div class="empty-state"><div class="empty-icon"><i class="bi bi-check-circle" aria-hidden="true"></i></div>{{ __('admin.no_pending_drivers') }}</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Chart Section -->
                <div class="row g-4 mb-4 animate-in" style="--i: 6">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-graph-up-arrow"></i></span>{{ __('admin.revenue_overview') }}</h2>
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
                                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-activity"></i></span>{{ __('admin.recent_activity') }}</h2>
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
                                    <div class="activity-item tone-green">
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
                                    <div class="activity-item tone-green">
                                        <div class="activity-icon">
                                            <i class="bi bi-currency-dollar"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_payment') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_payment_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item tone-orange">
                                        <div class="activity-icon">
                                            <i class="bi bi-exclamation-triangle"></i>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">{{ __('admin.activity_maintenance') }}</p>
                                            <small class="text-muted">{{ __('admin.activity_maintenance_detail') }}</small>
                                        </div>
                                    </div>
                                    <div class="activity-item tone-orange">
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
                <div class="row g-4 mb-4 animate-in" style="--i: 7">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-people"></i></span>{{ __('admin.user_growth') }}</h2>
                            </div>
                            <div class="card-body">
                                <div id="userGrowthChart" style="min-height: 280px;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-bag-check"></i></span>{{ __('admin.order_distribution') }}</h2>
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
                                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-list-check"></i></span>{{ __('admin.recent_orders') }}</h2>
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
                                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-hdd"></i></span>{{ __('admin.storage_status') }}</h2>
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
                                <h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>{{ __('admin.sales_location') }}</h2>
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
