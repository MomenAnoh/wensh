@extends('admin.layout')

@php($isEditing = $country->exists)

@section('title', __($isEditing ? 'admin.countries.edit' : 'admin.countries.add').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4 p-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">{{ __($isEditing ? 'admin.countries.edit' : 'admin.countries.add') }}</h1>
                <p class="text-muted mb-0">{{ __('admin.countries.description') }}</p>
            </div>
            <a href="{{ route('admin.countries.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left flip-rtl me-2"></i>{{ __('admin.countries.back') }}</a>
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

        <form method="POST" action="{{ $isEditing ? route('admin.countries.update', $country) : route('admin.countries.store') }}" enctype="multipart/form-data" class="card">
            @csrf
            @if($isEditing)
                @method('PUT')
            @endif
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="name_ar">{{ __('admin.countries.fields.name_ar') }}</label>
                                <input id="name_ar" class="form-control @error('name_ar') is-invalid @enderror" name="name_ar" value="{{ old('name_ar', $country->name_ar) }}" dir="rtl" required maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="name_en">{{ __('admin.countries.fields.name_en') }}</label>
                                <input id="name_en" class="form-control @error('name_en') is-invalid @enderror" name="name_en" value="{{ old('name_en', $country->name_en) }}" dir="ltr" required maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="phone_code">{{ __('admin.countries.fields.phone_code') }}</label>
                                <input id="phone_code" class="form-control @error('phone_code') is-invalid @enderror" name="phone_code" value="{{ old('phone_code', $country->phone_code) }}" dir="ltr" placeholder="+20" required maxlength="5">
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check form-switch mb-2">
                                    <input type="hidden" name="is_active" value="0">
                                    <input id="is_active" class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" @checked(old('is_active', $country->is_active))>
                                    <label class="form-check-label" for="is_active">{{ __('admin.countries.fields.is_active') }}</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="border rounded p-3 h-100">
                            <label class="form-label fw-semibold" for="logo">{{ __('admin.countries.fields.logo') }}</label>
                            <div class="d-flex align-items-center justify-content-center bg-body-tertiary rounded mb-3" style="min-height: 120px;">
                                <img src="{{ $country->logoUrl() ?? '' }}" alt="" class="img-fluid rounded border {{ $country->logo ? '' : 'd-none' }}" style="max-height: 100px;" data-preview-for="logo">
                                <span class="text-muted small {{ $country->logo ? 'd-none' : '' }}" data-preview-empty="logo">{{ __('admin.countries.no_logo') }}</span>
                            </div>
                            <input id="logo" type="file" class="form-control @error('logo') is-invalid @enderror" name="logo" accept="image/png,image/jpeg,image/webp" data-preview-input="logo" @required(! $isEditing)>
                            <div class="form-text">{{ __('admin.countries.logo_hint') }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end">
                <button class="btn btn-primary px-4" type="submit"><i class="bi bi-check2-circle me-1"></i>{{ __('admin.countries.save') }}</button>
            </div>
        </form>
    </div>
</main>

<script>
    document.querySelectorAll('[data-preview-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const field = input.dataset.previewInput;
            const preview = document.querySelector(`[data-preview-for="${field}"]`);
            const [file] = input.files;

            if (!file || !preview) {
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('d-none');
            document.querySelector(`[data-preview-empty="${field}"]`)?.classList.add('d-none');
        });
    });
</script>
@endsection
