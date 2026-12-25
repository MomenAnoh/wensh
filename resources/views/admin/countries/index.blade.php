@extends('admin.layout')

@section('title', __('admin.countries.title').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4 p-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __('admin.countries.title') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.countries.description') }}</p>
            </div>
            <a href="{{ route('admin.countries.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('admin.countries.add') }}</a>
        </div>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-header d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                <nav class="d-flex flex-wrap gap-2" aria-label="{{ __('admin.countries.filter') }}">
                    @foreach(['' => 'all', 'active' => 'active', 'inactive' => 'inactive'] as $key => $countKey)
                        <a href="{{ route('admin.countries.index', array_filter(['status' => $key, 'search' => $search])) }}" class="btn btn-sm {{ $status === ($key ?: null) ? 'btn-primary' : 'btn-outline-secondary' }}">
                            {{ __('admin.countries.filters.'.$countKey) }} <span class="badge text-bg-light ms-1">{{ $counts[$countKey] }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" action="{{ route('admin.countries.index') }}" class="d-flex gap-2" role="search" data-ajax-live>
                    @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    <input type="search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('admin.countries.search') }}" aria-label="{{ __('admin.countries.search') }}" maxlength="100">
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('admin.countries.fields.logo') }}</th>
                            <th>{{ __('admin.countries.fields.name_ar') }}</th>
                            <th>{{ __('admin.countries.fields.name_en') }}</th>
                            <th>{{ __('admin.countries.fields.phone_code') }}</th>
                            <th>{{ __('admin.countries.fields.status') }}</th>
                            <th class="text-end">{{ __('admin.countries.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($countries as $country)
                            <tr>
                                <td>
                                    @if($country->logo)
                                        <img src="{{ $country->logoUrl() }}" alt="{{ $country->name_en }}" width="48" height="32" class="rounded border object-fit-cover">
                                    @else
                                        <span class="d-inline-flex align-items-center justify-content-center rounded border bg-body-tertiary text-muted" style="width: 48px; height: 32px;"><i class="bi bi-flag"></i></span>
                                    @endif
                                </td>
                                <td dir="rtl">{{ $country->name_ar }}</td>
                                <td dir="ltr">{{ $country->name_en }}</td>
                                <td><span dir="ltr" class="font-monospace">{{ $country->phone_code }}</span></td>
                                <td>
                                    <form method="POST" action="{{ route('admin.countries.toggle-status', $country) }}">
                                        @csrf
                                        @method('PATCH')
                                        <div class="form-switch d-flex align-items-center gap-2 p-0 m-0">
                                            <input class="form-check-input float-none m-0" type="checkbox" role="switch" id="country-{{ $country->id }}-status" @checked($country->is_active) onchange="this.form.requestSubmit()">
                                            <label class="form-check-label" for="country-{{ $country->id }}-status">
                                                <span class="badge {{ $country->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ __($country->is_active ? 'admin.countries.filters.active' : 'admin.countries.filters.inactive') }}</span>
                                            </label>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="{{ route('admin.countries.edit', $country) }}" class="btn btn-sm btn-outline-primary" title="{{ __('admin.countries.edit') }}"><i class="bi bi-pencil"></i><span class="visually-hidden">{{ __('admin.countries.edit') }}</span></a>
                                        <form method="POST" action="{{ route('admin.countries.destroy', $country) }}" onsubmit="return confirm(@js(__('admin.countries.confirm_delete')))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" title="{{ __('admin.countries.delete') }}"><i class="bi bi-trash"></i><span class="visually-hidden">{{ __('admin.countries.delete') }}</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-5">{{ __('admin.countries.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($countries->total() > 0)<div class="card-footer">{{ $countries->onEachSide(1)->links('admin.partials.pagination', ['alwaysShow' => true]) }}</div>@endif
        </div>
    </div>
</main>
@endsection
