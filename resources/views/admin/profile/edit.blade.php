@extends('admin.layout')

@section('page', 'profile')
@section('title', __('admin.profile.title').' · '.__('admin.brand'))

@section('content')
<main id="main-content" class="admin-main">
    <div class="container-fluid p-4">
        <div class="mb-4">
            <h1 class="h3 mb-1">{{ __('admin.profile.title') }}</h1>
            <p class="text-muted mb-0">{{ __('admin.profile.description') }}</p>
        </div>

        @if(session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        <div class="row g-4">
            <div class="col-lg-6">
                <form method="POST" action="{{ route('admin.profile.update') }}" class="card h-100">
                    @csrf
                    @method('PUT')
                    <div class="card-header"><h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-person"></i></span>{{ __('admin.profile.account') }}</h2></div>
                    <div class="card-body d-flex flex-column gap-3">
                        @foreach(['name' => ['text', 'name'], 'email' => ['email', 'username']] as $field => [$type, $autocomplete])
                            <div>
                                <label class="form-label" for="{{ $field }}">{{ __('admin.profile.fields.'.$field) }}</label>
                                <input id="{{ $field }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $admin->{$field}) }}" class="form-control @error($field) is-invalid @enderror" autocomplete="{{ $autocomplete }}" required maxlength="255">
                                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                        <div>
                            <label class="form-label" for="email_password">{{ __('admin.profile.fields.current_password') }}</label>
                            <input id="email_password" type="password" name="email_password" class="form-control @error('email_password') is-invalid @enderror" autocomplete="current-password">
                            @error('email_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">{{ __('admin.profile.email_hint') }}</div>
                        </div>
                    </div>
                    <div class="card-footer text-end"><button class="btn btn-primary px-4" type="submit">{{ __('admin.profile.save') }}</button></div>
                </form>
            </div>

            <div class="col-lg-6">
                <form method="POST" action="{{ route('admin.profile.password.update') }}" class="card h-100">
                    @csrf
                    @method('PUT')
                    <div class="card-header"><h2 class="h5 card-title mb-0"><span class="card-title-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>{{ __('admin.profile.change_password') }}</h2></div>
                    <div class="card-body d-flex flex-column gap-3">
                        @foreach(['current_password' => 'current-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'] as $field => $autocomplete)
                            <div>
                                <label class="form-label" for="{{ $field }}">{{ __('admin.profile.fields.'.$field) }}</label>
                                <input id="{{ $field }}" type="password" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" autocomplete="{{ $autocomplete }}" required @if($field !== 'current_password') minlength="8" @endif>
                                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @if($field === 'password')<div class="form-text">{{ __('admin.profile.password_hint') }}</div>@endif
                            </div>
                        @endforeach
                    </div>
                    <div class="card-footer text-end"><button class="btn btn-primary px-4" type="submit">{{ __('admin.profile.change_password') }}</button></div>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
