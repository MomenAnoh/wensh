@extends('admin.layout')

@section('title', __('admin.car_types.title').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4 p-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __('admin.car_types.title') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.car_types.description') }}</p>
            </div>
            <a href="{{ route('admin.car-types.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('admin.car_types.add') }}</a>
        </div>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-header d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                <nav class="d-flex flex-wrap gap-2" aria-label="{{ __('admin.car_types.filter') }}">
                    @foreach(['' => 'all', 'active' => 'active', 'inactive' => 'inactive'] as $key => $countKey)
                        <a href="{{ route('admin.car-types.index', array_filter(['status' => $key, 'search' => $search])) }}" class="btn btn-sm {{ $status === ($key ?: null) ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ __('admin.car_types.filters.'.$countKey) }} <span class="badge text-bg-light ms-1">{{ $counts[$countKey] }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" action="{{ route('admin.car-types.index') }}" class="d-flex gap-2" role="search" data-ajax-live>
                    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('admin.car_types.search') }}" aria-label="{{ __('admin.car_types.search') }}" maxlength="100">
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('admin.car_types.fields.name_ar') }}</th>
                            <th>{{ __('admin.car_types.fields.name_en') }}</th>
                            <th>{{ __('admin.car_types.orders_count') }}</th>
                            <th>{{ __('admin.car_types.fields.status') }}</th>
                            <th class="text-end">{{ __('admin.car_types.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($carTypes as $carType)
                            <tr>
                                <td><span class="car-type-icon" aria-hidden="true"><i class="bi bi-car-front"></i></span></td>
                                <td><bdi>{{ $carType->name_ar }}</bdi></td>
                                <td><bdi>{{ $carType->name_en }}</bdi></td>
                                <td>{{ number_format($carType->orders_count) }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.car-types.toggle-status', $carType) }}">
                                        @csrf
                                        @method('PATCH')
                                        <div class="form-switch d-flex align-items-center gap-2 p-0 m-0">
                                            <input class="form-check-input float-none m-0" type="checkbox" role="switch" id="car-type-{{ $carType->id }}-status" @checked($carType->is_active) onchange="this.form.requestSubmit()">
                                            <label class="form-check-label" for="car-type-{{ $carType->id }}-status">
                                                <span class="badge {{ $carType->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ __($carType->is_active ? 'admin.car_types.filters.active' : 'admin.car_types.filters.inactive') }}</span>
                                            </label>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('admin.car-types.edit', $carType) }}" class="btn btn-sm btn-outline-primary" title="{{ __('admin.car_types.edit') }}"><i class="bi bi-pencil"></i><span class="visually-hidden">{{ __('admin.car_types.edit') }}</span></a>
                                        <form method="POST" action="{{ route('admin.car-types.destroy', $carType) }}" onsubmit="return confirm(@js(__('admin.car_types.confirm_delete')))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="{{ __('admin.car_types.delete') }}"><i class="bi bi-trash"></i><span class="visually-hidden">{{ __('admin.car_types.delete') }}</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">{{ __('admin.car_types.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($carTypes->total() > 0)<div class="card-footer">{{ $carTypes->onEachSide(1)->links('admin.partials.pagination', ['alwaysShow' => true]) }}</div>@endif
        </div>
    </div>
</main>
@endsection
