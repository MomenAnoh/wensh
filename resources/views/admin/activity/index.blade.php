@extends('admin.layout')

@section('page', 'activity')
@section('title', __('admin.activity.title').' · '.__('admin.brand'))

@section('content')
@php
    $filtersWithoutCategory = array_filter(\Illuminate\Support\Arr::except($filters, ['category']), fn ($value) => $value !== null);
    $hasAnyFilter = array_filter($filters) !== [];
@endphp
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4">
        <div class="mb-4">
            <h1 class="h3 mb-1">{{ __('admin.activity.title') }}</h1>
            <p class="text-muted mb-0">{{ __('admin.activity.description') }}</p>
        </div>

        <div class="card">
            <div class="card-header d-flex flex-column gap-3">
                <nav id="activity-categories" data-ajax-region class="d-flex flex-wrap gap-2" aria-label="{{ __('admin.activity.filters.category') }}">
                    <a href="{{ route('admin.activity.index', $filtersWithoutCategory) }}" class="filter-chip {{ $filters['category'] === null ? 'active' : '' }}">
                        {{ __('admin.all') }} <span class="filter-count">{{ number_format(array_sum($categoryCounts)) }}</span>
                    </a>
                    @foreach(App\Enums\ActivityCategory::cases() as $category)
                        <a href="{{ route('admin.activity.index', [...$filtersWithoutCategory, 'category' => $category->value]) }}" class="filter-chip {{ $filters['category'] === $category->value ? 'active' : '' }}">
                            <i class="bi {{ $category->icon() }}" aria-hidden="true"></i>{{ $category->label() }} <span class="filter-count">{{ number_format($categoryCounts[$category->value] ?? 0) }}</span>
                        </a>
                    @endforeach
                </nav>

                <form id="activity-filter-form" method="GET" action="{{ route('admin.activity.index') }}" data-ajax-target data-ajax-live role="search" class="d-flex flex-column flex-xl-row gap-2">
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                    <div class="orders-search flex-grow-1">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" name="search" value="{{ $filters['search'] }}" class="form-control" placeholder="{{ __('admin.activity.search_placeholder') }}" aria-label="{{ __('admin.search') }}" maxlength="100" autocomplete="off">
                        <span class="spinner-border spinner-border-sm orders-search-spinner" aria-hidden="true"></span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <select name="causer" class="form-select w-auto" aria-label="{{ __('admin.activity.filters.causer') }}">
                            <option value="">{{ __('admin.activity.filters.causer') }}: {{ __('admin.all') }}</option>
                            @foreach([...array_keys(App\Models\ActivityLog::CAUSERS), 'system'] as $causer)
                                <option value="{{ $causer }}" @selected($filters['causer'] === $causer)>{{ __('admin.activity.causers.'.$causer) }}</option>
                            @endforeach
                        </select>
                        <select name="event" class="form-select w-auto" aria-label="{{ __('admin.activity.filters.event') }}">
                            <option value="">{{ __('admin.activity.filters.event') }}: {{ __('admin.all') }}</option>
                            @foreach($events as $event)
                                <option value="{{ $event }}" @selected($filters['event'] === $event)>{{ Lang::has('admin.activity.events.'.$event) ? __('admin.activity.events.'.$event) : $event }}</option>
                            @endforeach
                        </select>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control w-auto" aria-label="{{ __('admin.activity.filters.date_from') }}" title="{{ __('admin.activity.filters.date_from') }}">
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control w-auto" aria-label="{{ __('admin.activity.filters.date_to') }}" title="{{ __('admin.activity.filters.date_to') }}">
                        <span id="activity-clear" data-ajax-region>
                            @if($hasAnyFilter)
                                <a href="{{ route('admin.activity.index') }}" class="btn btn-light-outline" data-ajax-target><i class="bi bi-x-lg me-1" aria-hidden="true"></i>{{ __('admin.orders.clear') }}</a>
                            @endif
                        </span>
                    </div>
                </form>
            </div>

            <div id="activity-results" data-ajax-region class="orders-results">
                @if($errors->any())
                    <div class="alert alert-danger m-3 mb-0" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('admin.activity.columns.causer') }}</th>
                                <th>{{ __('admin.activity.columns.category') }}</th>
                                <th>{{ __('admin.activity.columns.event') }}</th>
                                <th>{{ __('admin.activity.columns.subject') }}</th>
                                <th>{{ __('admin.activity.columns.details') }}</th>
                                <th>{{ __('admin.activity.columns.time') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                @php($changes = $log->changedFields())
                                <tr>
                                    <td><strong><bdi>{{ $log->causer_name ?? __('admin.activity.causers.system') }}</bdi></strong>@if($log->causer_type)<br><small class="text-muted">{{ __('admin.activity.causers.'.$log->causerKind()) }}</small>@endif</td>
                                    <td><span class="status-pill tone-{{ $log->category->tone() }}"><i class="bi {{ $log->category->icon() }}" aria-hidden="true"></i>{{ $log->category->label() }}</span></td>
                                    <td>{{ $log->eventLabel() }}</td>
                                    <td>
                                        @if($log->subjectTypeLabel())<small class="text-muted d-block">{{ $log->subjectTypeLabel() }}</small>@endif
                                        @if($log->subjectUrl())
                                            <a href="{{ $log->subjectUrl() }}"><bdi>{{ $log->subject_label }}</bdi></a>
                                        @else
                                            <bdi>{{ $log->subject_label ?? '—' }}</bdi>
                                        @endif
                                    </td>
                                    <td>
                                        @if($changes !== [])
                                            <details class="activity-changes">
                                                <summary>{{ __('admin.activity.changes', ['count' => count($changes)]) }}</summary>
                                                <dl dir="ltr">
                                                    @foreach($changes as $change)
                                                        <div>
                                                            <dt>{{ $change['field'] }}</dt>
                                                            <dd>@if($change['old'] !== null)<del>{{ $change['old'] }}</del>@endif @if($change['new'] !== null)<ins>{{ $change['new'] }}</ins>@endif</dd>
                                                        </div>
                                                    @endforeach
                                                </dl>
                                            </details>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap"><span dir="ltr">{{ $log->created_at->format('Y-m-d H:i:s') }}</span><br><small class="text-muted" @if($log->user_agent) title="{{ $log->user_agent }}" @endif>{{ $log->created_at->diffForHumans() }}@if($log->ip_address) · <bdi>{{ $log->ip_address }}</bdi>@endif</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty-state"><div class="empty-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></div>{{ __('admin.activity.empty') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($logs->total() > 0)<div class="card-footer">{{ $logs->onEachSide(1)->links('admin.partials.pagination', ['alwaysShow' => true]) }}</div>@endif
            </div>
        </div>
    </div>
</main>
@endsection
