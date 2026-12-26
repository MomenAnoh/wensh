<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <script>
        try {
            const savedTheme = localStorage.getItem('theme');
            const preferredTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.bsTheme = ['light', 'dark'].includes(savedTheme) ? savedTheme : preferredTheme;
        } catch {
            document.documentElement.dataset.bsTheme = 'light';
        }
    </script>
    <link rel="icon" type="image/svg+xml" href="{{ asset('metis/assets/images/wensh-pin.svg') }}">
    <title>{{ __('admin.password_reset.new_title') }} · {{ __('admin.brand') }}</title>
    @vite(['resources/metis/scripts/auth.js'])
</head>
<body data-locale="{{ app()->getLocale() }}" data-page="login">
    <div class="auth-layout">
        <main class="auth-main">
            <div class="auth-topbar">
                <a class="auth-brand" href="{{ route('login') }}">
                    <img src="{{ asset('metis/assets/images/wensh-pin.svg') }}" alt="">
                    <span>{{ __('admin.brand') }}</span>
                </a>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('admin.language.update') }}">
                        @csrf
                        <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ app()->getLocale() === 'ar' ? 'English' : 'العربية' }}</button>
                    </form>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-theme-toggle aria-label="{{ __('admin.toggle_theme') }}">
                        <i class="bi bi-sun-fill theme-icon-light"></i>
                        <i class="bi bi-moon-fill theme-icon-dark d-none"></i>
                    </button>
                </div>
            </div>

            <div class="auth-body">
                <div class="auth-heading">
                    <h1>{{ __('admin.password_reset.new_title') }}</h1>
                    <p>{{ __('admin.password_reset.code_sent_to') }} <bdi class="fw-semibold">{{ $email }}</bdi></p>
                </div>

                @if(session('status'))
                    <div class="alert alert-success py-2 px-3 small" role="status">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger py-2 px-3 small" role="alert">{{ $errors->first() }}</div>
                @endif

                <form class="auth-form" method="POST" action="{{ route('admin.password.update') }}">
                    @csrf
                    <input type="hidden" name="username" value="{{ $email }}" autocomplete="username">
                    <div class="mb-3">
                        <label class="form-label" for="reset-code">{{ __('admin.password_reset.code') }}</label>
                        <input type="text" class="form-control auth-otp" id="reset-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{4,6}" maxlength="6" dir="ltr" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reset-password">{{ __('admin.password_reset.new_password') }}</label>
                        <input type="password" class="form-control" id="reset-password" name="password" autocomplete="new-password" minlength="8" required>
                        <div class="form-text">{{ __('admin.profile.password_hint') }}</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="reset-password-confirmation">{{ __('admin.profile.fields.password_confirmation') }}</label>
                        <input type="password" class="form-control" id="reset-password-confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('admin.password_reset.save') }}</button>
                </form>
                <form method="POST" action="{{ route('admin.password.email') }}" class="text-center mt-3">
                    @csrf
                    <input type="hidden" name="email" value="{{ $email }}">
                    <button type="submit" class="btn btn-link btn-sm">{{ __('admin.password_reset.resend') }}</button>
                </form>

                <p class="auth-footnote"><a href="{{ route('login') }}">{{ __('admin.password_reset.back_to_login') }}</a></p>
            </div>

            <p class="auth-legal">{{ __('admin.login_brand') }}</p>
        </main>

        <aside class="auth-aside">
            <div class="auth-aside-inner">
                <p class="auth-quote">{{ __('admin.login_quote') }}</p>
                <ul class="auth-points">
                    <li><i class="bi bi-check"></i><span>{{ __('admin.login_point_review') }}</span></li>
                    <li><i class="bi bi-check"></i><span>{{ __('admin.login_point_manage') }}</span></li>
                    <li><i class="bi bi-check"></i><span>{{ __('admin.login_point_secure') }}</span></li>
                </ul>
                <dl class="auth-stats">
                    <div><dt>24/7</dt><dd>{{ __('admin.login_followup') }}</dd></div>
                    <div><dt>{{ __('admin.login_secure') }}</dt><dd>{{ __('admin.login_title') }}</dd></div>
                    <div><dt>{{ __('admin.brand') }}</dt><dd>{{ __('admin.login_one_platform') }}</dd></div>
                </dl>
            </div>
        </aside>
    </div>
</body>
</html>
