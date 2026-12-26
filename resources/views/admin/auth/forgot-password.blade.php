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
    <title>{{ __('admin.password_reset.title') }} · {{ __('admin.brand') }}</title>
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
                    <h1>{{ __('admin.password_reset.title') }}</h1>
                    <p>{{ __('admin.password_reset.description') }}</p>
                </div>

                @if(session('status'))
                    <div class="alert alert-success py-2 px-3 small" role="status">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger py-2 px-3 small" role="alert">{{ $errors->first() }}</div>
                @endif

                <form class="auth-form" method="POST" action="{{ route('admin.password.email') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="reset-email">{{ __('admin.email') }}</label>
                        <input type="email" class="form-control" id="reset-email" name="email" value="{{ old('email') }}" autocomplete="username" placeholder="admin@example.com" dir="ltr" required autofocus maxlength="255">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">{{ __('admin.password_reset.send') }}</button>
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
