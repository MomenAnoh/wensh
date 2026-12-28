@extends('admin.layout')

@section('title', __('admin.orders.title').' · '.__('admin.brand'))

@section('content')
@php
    $statusTones = ['pending' => 'warning', 'pending_for_payed' => 'warning', 'accepted' => 'info', 'in_way' => 'primary', 'pending_user_completion' => 'warning', 'completed' => 'success', 'cancelled' => 'danger'];
    $totalOrders = array_sum($statusCounts);
    $filtersWithoutStatus = array_filter(\Illuminate\Support\Arr::except($filters, ['status']), fn ($value) => $value !== null);
    $hasAnyFilter = collect($filters)->except(['sort', 'per_page'])->filter()->isNotEmpty();
@endphp
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __('admin.orders.title') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.orders.description') }}</p>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex flex-column gap-3">
                <nav id="orders-status-chips" data-ajax-region class="d-flex flex-wrap gap-2" aria-label="{{ __('admin.orders.status') }}">
                    <a href="{{ route('admin.orders.index', $filtersWithoutStatus) }}"
                       class="filter-chip {{ $filters['status'] === null ? 'active' : '' }}">
                        {{ __('admin.orders.all') }} <span class="filter-count">{{ number_format($totalOrders) }}</span>
                    </a>
                    @foreach(App\Enums\OrderStatus::cases() as $statusOption)
                        <a href="{{ route('admin.orders.index', [...$filtersWithoutStatus, 'status' => $statusOption->value]) }}"
                           class="filter-chip {{ $filters['status'] === $statusOption->value ? 'active' : '' }}">
                            {{ __('admin.orders.statuses.'.$statusOption->value) }} <span class="filter-count">{{ number_format($statusCounts[$statusOption->value] ?? 0) }}</span>
                        </a>
                    @endforeach
                </nav>

                <form id="orders-filter-form" method="GET" action="{{ route('admin.orders.index') }}" data-ajax-target data-ajax-live role="search">
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">

                    <div class="d-flex flex-column flex-lg-row gap-2">
                        <div class="orders-search flex-grow-1">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control" placeholder="{{ __('admin.orders.search_placeholder') }}" aria-label="{{ __('admin.orders.search') }}" maxlength="100" autocomplete="off">
                            <span class="spinner-border spinner-border-sm orders-search-spinner" aria-hidden="true"></span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <select name="type" class="form-select w-auto" aria-label="{{ __('admin.orders.type') }}">
                                <option value="">{{ __('admin.orders.type') }}: {{ __('admin.orders.all') }}</option>
                                @foreach(['normal', 'scheduled'] as $typeOption)
                                    <option value="{{ $typeOption }}" @selected($filters['type'] === $typeOption)>{{ __('admin.orders.types.'.$typeOption) }}</option>
                                @endforeach
                            </select>
                            <select name="sort" class="form-select w-auto" aria-label="{{ __('admin.orders.filters.sort') }}">
                                @foreach(['' => 'latest', 'oldest' => 'oldest', 'price_desc' => 'price_desc', 'price_asc' => 'price_asc', 'offers_desc' => 'offers_desc'] as $sortValue => $sortLabel)
                                    <option value="{{ $sortValue }}" @selected(($filters['sort'] ?? '') === $sortValue)>{{ __('admin.orders.sorts.'.$sortLabel) }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-light-outline" type="button" data-bs-toggle="collapse" data-bs-target="#orders-advanced-filters" aria-expanded="{{ $activeAdvancedFilters > 0 ? 'true' : 'false' }}" aria-controls="orders-advanced-filters">
                                <i class="bi bi-sliders me-1" aria-hidden="true"></i>{{ __('admin.orders.advanced_filters') }}
                                <span id="orders-advanced-count" data-ajax-region class="filter-count {{ $activeAdvancedFilters > 0 ? '' : 'd-none' }}">{{ $activeAdvancedFilters }}</span>
                            </button>
                            <span id="orders-clear" data-ajax-region>
                                @if($hasAnyFilter)
                                    <a href="{{ route('admin.orders.index') }}" class="btn btn-light-outline" data-ajax-target><i class="bi bi-x-lg me-1" aria-hidden="true"></i>{{ __('admin.orders.clear') }}</a>
                                @endif
                            </span>
                            <noscript><button class="btn btn-primary" type="submit">{{ __('admin.orders.search') }}</button></noscript>
                        </div>
                    </div>

                    <div id="orders-advanced-filters" class="collapse {{ $activeAdvancedFilters > 0 ? 'show' : '' }}">
                        <div class="orders-advanced row g-3 mt-1">
                            <div class="col-sm-6 col-lg-3">
                                <label class="form-label small" for="filter-car-type">{{ __('admin.orders.filters.car_type_id') }}</label>
                                <select id="filter-car-type" name="car_type_id" class="form-select">
                                    <option value="">{{ __('admin.orders.all') }}</option>
                                    @foreach($carTypes as $carType)
                                        <option value="{{ $carType->id }}" @selected($filters['car_type_id'] === (string) $carType->id)>{{ $carType->{'name_'.app()->getLocale()} }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label class="form-label small" for="filter-payment">{{ __('admin.orders.filters.payment_method') }}</label>
                                <select id="filter-payment" name="payment_method" class="form-select">
                                    <option value="">{{ __('admin.orders.all') }}</option>
                                    @foreach(['cash', 'online'] as $method)
                                        <option value="{{ $method }}" @selected($filters['payment_method'] === $method)>{{ __('admin.orders.payment_methods.'.$method) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label class="form-label small" for="filter-offers">{{ __('admin.orders.filters.offers') }}</label>
                                <select id="filter-offers" name="offers" class="form-select">
                                    <option value="">{{ __('admin.orders.all') }}</option>
                                    @foreach(['with', 'without', 'accepted'] as $offersOption)
                                        <option value="{{ $offersOption }}" @selected($filters['offers'] === $offersOption)>{{ __('admin.orders.offers_filter.'.$offersOption) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <label class="form-label small" for="filter-per-page">{{ __('admin.orders.filters.per_page') }}</label>
                                <select id="filter-per-page" name="per_page" class="form-select">
                                    @foreach(['' => 15, '30' => 30, '50' => 50, '100' => 100] as $perPageValue => $perPageLabel)
                                        <option value="{{ $perPageValue }}" @selected(($filters['per_page'] ?? '') === (string) $perPageValue)>{{ $perPageLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <span class="form-label small d-block">{{ __('admin.orders.filters.created_between') }}</span>
                                <div class="input-group">
                                    <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control" aria-label="{{ __('admin.orders.filters.date_from') }}">
                                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control" aria-label="{{ __('admin.orders.filters.date_to') }}">
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <span class="form-label small d-block">{{ __('admin.orders.filters.scheduled_between') }}</span>
                                <div class="input-group">
                                    <input type="date" name="scheduled_from" value="{{ $filters['scheduled_from'] }}" class="form-control" aria-label="{{ __('admin.orders.filters.scheduled_from') }}">
                                    <input type="date" name="scheduled_to" value="{{ $filters['scheduled_to'] }}" class="form-control" aria-label="{{ __('admin.orders.filters.scheduled_to') }}">
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <span class="form-label small d-block">{{ __('admin.orders.filters.price_between') }}</span>
                                <div class="input-group">
                                    <input type="number" name="price_min" value="{{ $filters['price_min'] }}" min="0" step="0.01" class="form-control" placeholder="{{ __('admin.orders.filters.min') }}" aria-label="{{ __('admin.orders.filters.price_min') }}">
                                    <input type="number" name="price_max" value="{{ $filters['price_max'] }}" min="0" step="0.01" class="form-control" placeholder="{{ __('admin.orders.filters.max') }}" aria-label="{{ __('admin.orders.filters.price_max') }}">
                                    <span class="input-group-text">{{ __('admin.orders.currency') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div id="orders-results" data-ajax-region class="orders-results">
                @if($errors->any())
                    <div class="alert alert-danger m-3 mb-0" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="d-flex justify-content-between align-items-center px-3 pt-3 small text-muted">
                    <span>{{ __('admin.orders.results', ['count' => number_format($orders->total())]) }}</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 orders-table">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('admin.orders.order') }}</th>
                                <th>{{ __('admin.orders.customer') }}</th>
                                <th>{{ __('admin.orders.route') }}</th>
                                <th>{{ __('admin.orders.schedule') }}</th>
                                <th>{{ __('admin.orders.price') }}</th>
                                <th>{{ __('admin.orders.offers') }}</th>
                                <th>{{ __('admin.orders.status') }}</th>
                                <th><span class="visually-hidden">{{ __('admin.orders.view') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                                <tr class="order-row" data-href="{{ route('admin.orders.show', $order) }}">
                                    <td>
                                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold text-decoration-none order-number">#{{ $order->id }}</a>
                                        <div class="small text-muted">{{ $order->created_at->format('Y-m-d H:i') }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $order->user?->name ?? '—' }}</div>
                                        <div class="small text-muted" dir="ltr">{{ $order->user?->phone_code }} {{ $order->user?->phone }}</div>
                                    </td>
                                    <td class="route-cell">
                                        <div class="route-line"><span class="route-dot route-dot-from" aria-hidden="true"></span><span class="text-truncate" title="{{ $order->from_address }}">{{ $order->from_address ?: __('admin.orders.from') }}</span></div>
                                        <div class="route-line"><span class="route-dot route-dot-to" aria-hidden="true"></span><span class="text-truncate" title="{{ $order->to_address }}">{{ $order->to_address ?: __('admin.orders.to') }}</span></div>
                                    </td>
                                    <td>
                                        @if($order->type === 'scheduled')
                                            <span class="status-pill tone-info"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ __('admin.orders.types.scheduled') }}</span>
                                            <div class="small text-muted mt-1">{{ $order->scheduled_day?->format('Y-m-d') }} · {{ $order->scheduled_time ? \Illuminate\Support\Carbon::parse($order->scheduled_time)->format('h:i A') : '' }}</div>
                                        @else
                                            <span class="status-pill tone-neutral"><i class="bi bi-lightning-charge" aria-hidden="true"></i>{{ __('admin.orders.types.normal') }}</span>
                                        @endif
                                        <div class="small text-muted mt-1">{{ $order->carType?->{'name_'.app()->getLocale()} }}</div>
                                    </td>
                                    <td class="fw-semibold text-nowrap">{{ number_format((float) $order->driver_price, 2) }} <small class="text-muted">{{ __('admin.orders.currency') }}</small></td>
                                    <td><span class="offers-count">{{ $order->offers_count }}</span></td>
                                    <td><span class="status-pill tone-{{ $statusTones[$order->status->value] ?? 'neutral' }}">{{ __('admin.orders.statuses.'.$order->status->value) }}</span></td>
                                    <td class="text-end"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-light-outline">{{ __('admin.orders.view') }}</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon"><i class="bi bi-bag-check" aria-hidden="true"></i></div>{{ __('admin.orders.empty') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($orders->hasPages())
                    <div class="card-footer">{{ $orders->onEachSide(1)->links('admin.partials.pagination') }}</div>
                @endif
            </div>
        </div>
    </div>
</main>
@endsection
