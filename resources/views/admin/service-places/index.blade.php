@extends('admin.layout')

@section('title', __('admin.service_places.title').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4 p-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __('admin.service_places.title') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.service_places.description') }}</p>
            </div>
            <a href="{{ route('admin.service-places.create', array_filter(['type' => $type?->value])) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('admin.service_places.add') }}</a>
        </div>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-header d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                <nav class="d-flex flex-wrap gap-2" aria-label="{{ __('admin.service_places.filter') }}">
                    <a href="{{ route('admin.service-places.index', array_filter(['status' => $status, 'search' => $search])) }}" class="btn btn-sm {{ $type === null ? 'btn-primary' : 'btn-outline-secondary' }}">
                        {{ __('admin.service_places.filters.all') }} <span class="badge text-bg-light ms-1">{{ $total }}</span>
                    </a>
                    @foreach($types as $option)
                        <a href="{{ route('admin.service-places.index', array_filter(['type' => $option->value, 'status' => $status, 'search' => $search])) }}" class="btn btn-sm {{ $type === $option ? 'btn-primary' : 'btn-outline-secondary' }}">
                            <i class="bi {{ $option->icon() }} me-1" aria-hidden="true"></i>{{ $option->label() }} <span class="badge text-bg-light ms-1">{{ $typeCounts[$option->value] ?? 0 }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" action="{{ route('admin.service-places.index') }}" class="d-flex gap-2" role="search" data-ajax-live>
                    @if($type)<input type="hidden" name="type" value="{{ $type->value }}">@endif
                    <select name="status" class="form-select form-select-sm w-auto" aria-label="{{ __('admin.service_places.fields.status') }}">
                        <option value="">{{ __('admin.service_places.all_statuses') }}</option>
                        @foreach(['active', 'inactive'] as $option)
                            <option value="{{ $option }}" @selected($status === $option)>{{ __('admin.service_places.filters.'.$option) }}</option>
                        @endforeach
                    </select>
                    <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('admin.service_places.search') }}" aria-label="{{ __('admin.service_places.search') }}" maxlength="100">
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('admin.service_places.fields.type') }}</th>
                            <th>{{ __('admin.service_places.fields.name_ar') }}</th>
                            <th>{{ __('admin.service_places.fields.name_en') }}</th>
                            <th>{{ __('admin.service_places.fields.address') }}</th>
                            <th>{{ __('admin.service_places.fields.status') }}</th>
                            <th class="text-end">{{ __('admin.service_places.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($places as $place)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2 text-nowrap">
                                        <span class="car-type-icon" aria-hidden="true"><i class="bi {{ $place->type->icon() }}"></i></span>
                                        {{ $place->type->label() }}
                                    </div>
                                </td>
                                <td><bdi>{{ $place->name_ar }}</bdi></td>
                                <td><bdi>{{ $place->name_en }}</bdi></td>
                                <td>
                                    <bdi>{{ $place->address }}</bdi>
                                    <a class="d-block small text-nowrap" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ $place->latitude }},{{ $place->longitude }}"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ __('admin.service_places.open_in_maps') }}</a>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.service-places.toggle-status', $place) }}">
                                        @csrf
                                        @method('PATCH')
                                        <div class="form-switch d-flex align-items-center gap-2 p-0 m-0">
                                            <input class="form-check-input float-none m-0" type="checkbox" role="switch" id="service-place-{{ $place->id }}-status" @checked($place->is_active) onchange="this.form.requestSubmit()">
                                            <label class="form-check-label" for="service-place-{{ $place->id }}-status">
                                                <span class="badge {{ $place->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ __($place->is_active ? 'admin.service_places.filters.active' : 'admin.service_places.filters.inactive') }}</span>
                                            </label>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('admin.service-places.edit', $place) }}" class="btn btn-sm btn-outline-primary" title="{{ __('admin.service_places.edit') }}"><i class="bi bi-pencil"></i><span class="visually-hidden">{{ __('admin.service_places.edit') }}</span></a>
                                        <form method="POST" action="{{ route('admin.service-places.destroy', $place) }}" onsubmit="return confirm(@js(__('admin.service_places.confirm_delete')))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="{{ __('admin.service_places.delete') }}"><i class="bi bi-trash"></i><span class="visually-hidden">{{ __('admin.service_places.delete') }}</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">{{ __('admin.service_places.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($places->total() > 0)<div class="card-footer">{{ $places->onEachSide(1)->links('admin.partials.pagination', ['alwaysShow' => true]) }}</div>@endif
        </div>
    </div>
</main>
@endsection
