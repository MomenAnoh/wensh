<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" data-bs-theme="light">
<head>
    <!-- Meta Tags -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta name="description" content="{{ __('admin.dashboard_title') }}">
    <meta name="keywords" content="bootstrap, admin, dashboard, template, modern, responsive">
    <meta name="author" content="Bootstrap Admin Template">

    <script>
        try {
            const savedTheme = localStorage.getItem('theme');
            const preferredTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.bsTheme = ['light', 'dark'].includes(savedTheme) ? savedTheme : preferredTheme;
        } catch {
            document.documentElement.dataset.bsTheme = 'light';
        }
    </script>
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:title" content="Modern Bootstrap Admin Template">
    <meta property="og:description" content="Clean and modern admin dashboard template built with Bootstrap 5">
    <meta property="og:type" content="website">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('metis/assets/icons/favicon.svg') }}">
    <link rel="icon" type="image/png" href="{{ asset('metis/assets/icons/favicon.png') }}">
    
    <!-- Preconnect to external domains -->
    
    <!-- Fonts -->
    
    <!-- Title -->
    <title>@yield('title', __('admin.dashboard_title'))</title>
    @vite(['resources/metis/scripts/main.js'])
    @stack('styles')
    
    <!-- Theme Color -->
    <meta name="theme-color" content="#2563eb">
    
</head>

<body data-locale="{{ app()->getLocale() }}" data-page="@yield('page', 'dashboard')" data-search-dashboard="{{ __('admin.dashboard') }}" data-search-drivers="{{ __('admin.drivers') }}" data-search-type="{{ __('admin.page_type') }}" data-search-placeholder="{{ __('admin.search_placeholder') }}" data-dashboard-url="{{ route('admin.dashboard') }}" data-drivers-url="{{ route('admin.drivers.index') }}" data-ajax-error="{{ __('admin.ajax_error') }}" class="admin-layout">
    <a href="#main-content" class="skip-link">{{ __('admin.skip_to_content') }}</a>
    <!-- Loading Screen -->
    <div id="loading-screen" class="loading-screen">
        <div class="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">{{ __('admin.loading') }}</span>
            </div>
        </div>
    </div>

    <!-- Admin App Container -->
    <div class="admin-app">
        <!-- Main Wrapper -->
        <div class="admin-wrapper" id="admin-wrapper">

        <!-- Header -->
        <header class="admin-header">
            <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
                <div class="container-fluid">
                    <!-- Logo/Brand - Now first on the left -->
                    <a class="navbar-brand d-flex align-items-center" href="{{ route('admin.dashboard') }}">
                        @php($appLogo = \App\Models\Setting::query()->value('logo'))
                        <img src="{{ $appLogo ? \Illuminate\Support\Facades\Storage::disk('public')->url($appLogo) : asset('metis/assets/images/logo.svg') }}" alt="{{ __('admin.brand') }}" height="32" class="d-inline-block align-text-top me-2 rounded">
                        <span class="h4 mb-0 fw-bold text-primary-emphasis">{{ __('admin.brand') }}</span>
                    </a>

                    <!-- Sidebar Toggle -->
                    <button class="hamburger-menu" type="button" data-sidebar-toggle aria-label="{{ __('admin.toggle_sidebar') }}">
                        <i class="bi bi-list"></i>
                    </button>

                    <div class="search-container flex-grow-1 mx-4" x-data="searchComponent">
                        <div class="position-relative">
                            <input type="search" class="form-control" placeholder="{{ __('admin.search_placeholder') }}" x-model="query" @input="search()" data-search-input aria-label="{{ __('admin.search') }}">
                            <i class="bi bi-search position-absolute top-50 end-0 translate-middle-y me-3"></i>
                            <div x-cloak x-show="results.length > 0" x-transition class="search-results position-absolute top-100 start-0 w-100 bg-white border rounded-2 shadow-lg mt-1 z-3">
                                <template x-for="result in results" :key="result.title">
                                    <a :href="result.url" class="d-block px-3 py-2 text-decoration-none text-dark border-bottom">
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-file-text me-2 text-muted"></i>
                                            <span x-text="result.title"></span>
                                            <small class="ms-auto text-muted" x-text="result.type"></small>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Right Side Icons -->
                    <div class="navbar-nav flex-row gap-2">
                        <!-- Theme Toggle with Alpine.js -->
                        <div>
                            <button class="btn btn-outline-secondary" 
                                    type="button"
                                    data-theme-toggle
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="bottom"
                                    title="{{ __('admin.toggle_theme') }}">
                                <i class="bi bi-sun-fill theme-icon-light"></i>
                                <i class="bi bi-moon-fill theme-icon-dark d-none"></i>
                            </button>
                        </div>


                        <div class="dropdown">
                            <button class="btn btn-outline-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('admin.language') }}">
                                <i class="bi bi-translate me-1"></i>{{ strtoupper(app()->getLocale()) }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><form method="POST" action="{{ route('admin.language.update') }}" data-ajax="false">@csrf<input type="hidden" name="locale" value="ar"><button class="dropdown-item {{ app()->getLocale() === 'ar' ? 'active' : '' }}" type="submit">العربية</button></form></li>
                                <li><form method="POST" action="{{ route('admin.language.update') }}" data-ajax="false">@csrf<input type="hidden" name="locale" value="en"><button class="dropdown-item {{ app()->getLocale() === 'en' ? 'active' : '' }}" type="submit">English</button></form></li>
                            </ul>
                        </div>
                        <!-- User Menu -->
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary d-flex align-items-center" 
                                    type="button" 
                                    data-bs-toggle="dropdown" 
                                    aria-expanded="false">
                                <img src="{{ asset('metis/assets/images/avatar-placeholder.svg') }}" 
                                     alt="" 
                                     width="24" 
                                     height="24" 
                                     class="rounded-circle me-2">
                                <span class="d-none d-md-inline">{{ auth('admin')->user()->name }}</span>
                                <i class="bi bi-chevron-down ms-1"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><form method="POST" action="{{ route('admin.logout') }}" data-ajax="false">@csrf<button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2"></i>{{ __('admin.logout') }}</button></form></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>
        </header>

        <!-- Sidebar -->
        <aside class="admin-sidebar" id="admin-sidebar">
            <div class="sidebar-content">
                <nav class="sidebar-nav" aria-label="{{ __('admin.main_menu') }}">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                                <i class="bi bi-speedometer2"></i><span>{{ __('admin.dashboard') }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.drivers.*') ? 'active' : '' }}" href="{{ route('admin.drivers.index') }}">
                                <i class="bi bi-people"></i><span>{{ __('admin.drivers') }}</span>
                                @if(isset($sidebarPendingCount) && $sidebarPendingCount > 0)<span class="badge bg-warning rounded-pill ms-auto">{{ $sidebarPendingCount }}</span>@endif
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">
                                <i class="bi bi-bag-check"></i><span>{{ __('admin.orders.title') }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.content.*') ? 'active' : '' }}" href="{{ route('admin.content.index') }}">
                                <i class="bi bi-file-earmark-text"></i><span>{{ __('admin.content.title') }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.countries.*') ? 'active' : '' }}" href="{{ route('admin.countries.index') }}">
                                <i class="bi bi-globe2"></i><span>{{ __('admin.countries.title') }}</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">
                                <i class="bi bi-gear"></i><span>{{ __('admin.app_settings.title') }}</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>

        <!-- Sidebar Backdrop (mobile overlay) -->
        <div class="sidebar-backdrop" aria-hidden="true"></div>
        <!-- Main Content (swapped in place by ajax navigation) -->
        <div id="ajax-page" class="ajax-page">
            @yield('content')
            @stack('scripts')
        </div>


        <!-- Footer -->
        <footer class="admin-footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-0 text-muted">© {{ now()->year }} {{ __('admin.footer') }}</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <p class="mb-0 text-muted">Metis</p>
                    </div>
                </div>
            </div>
        </footer>
        </div> <!-- /.admin-wrapper -->
    </div>

    <!-- Toast Container -->
    <div aria-live="polite" aria-atomic="true" class="position-fixed top-0 end-0 p-3" style="z-index: 11">
        <div id="toast-container"></div>
    </div>
</body>
</html> 
