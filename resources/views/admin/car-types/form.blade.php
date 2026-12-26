@extends('admin.layout')

@php($isEditing = $carType->exists)

@section('title', __($isEditing ? 'admin.car_types.edit' : 'admin.car_types.add').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4 p-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __($isEditing ? 'admin.car_types.edit' : 'admin.car_types.add') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.car_types.description') }}</p>
            </div>
            <a href="{{ route('admin.car-types.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left flip-rtl me-2"></i>{{ __('admin.car_types.back') }}</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $isEditing ? route('admin.car-types.update', $carType) : route('admin.car-types.store') }}" class="card">
            @csrf
            @if($isEditing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name_ar">{{ __('admin.car_types.fields.name_ar') }}</label>
                        <input id="name_ar" class="form-control @error('name_ar') is-invalid @enderror" name="name_ar" value="{{ old('name_ar', $carType->name_ar) }}" dir="rtl" required maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="name_en">{{ __('admin.car_types.fields.name_en') }}</label>
                        <input id="name_en" class="form-control @error('name_en') is-invalid @enderror" name="name_en" value="{{ old('name_en', $carType->name_en) }}" dir="ltr" required maxlength="255">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input id="is_active" class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $carType->is_active))>
                            <label class="form-check-label" for="is_active">{{ __('admin.car_types.fields.is_active') }}</label>
                        </div>
                        <div class="form-text">{{ __('admin.car_types.active_hint') }}</div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary px-4" type="submit"><i class="bi bi-check2-circle me-1"></i>{{ __('admin.car_types.save') }}</button>
            </div>
        </form>
    </div>
</main>

@endsection
