<!doctype html>
<html lang="id" data-bs-theme="light" data-bs-navbar-position="vertical" data-bs-navbar-style="floating">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'eRAT') — eRAT Koperasi Kredit Rukun</title>
    @include('layouts.partials.theme-init')
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler.min.css') }}?v={{ filemtime(public_path('vendor/tabler/tabler.min.css')) }}">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}?v={{ filemtime(public_path('vendor/tabler/tabler-icons.min.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/erat.css') }}?v={{ filemtime(public_path('css/erat.css')) }}">
</head>
<body class="erat-app @yield('body-class')">
<a class="erat-skip-link" href="#konten-utama">Lewati ke konten utama</a>
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg" aria-label="Navigasi utama">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-controls="sidebar-menu" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="navbar-brand navbar-brand-autodark">
                <a href="{{ route('dashboard') }}" class="erat-brand text-reset text-decoration-none d-flex align-items-center gap-2">
                    <span class="erat-brand-mark bg-primary text-white rounded-2 d-inline-flex align-items-center justify-content-center fw-bold">eR</span>
                    <span class="erat-brand-teks">
                        <span class="erat-brand-title d-block fw-bold">eRAT</span>
                        <span class="erat-brand-subtitle d-block text-secondary">Koperasi Kredit Rukun</span>
                    </span>
                </a>
            </div>

            {{-- Tabler memindahkan .navbar-footer ke dasar sidebar pada layar lebar. --}}
            <div class="navbar-footer ms-auto ms-lg-0">
                <ul class="navbar-nav flex-row align-items-center justify-content-end gap-1">
                    <li class="nav-item">
                        @include('layouts.partials.theme-toggle')
                    </li>
                    @include('layouts.partials.user-menu')
                </ul>
            </div>

            <nav class="collapse navbar-collapse" id="sidebar-menu" aria-label="Menu aplikasi">
                <ul class="navbar-nav pt-lg-3">
                    <li class="nav-item">
                        <span class="nav-link erat-meeting-context text-secondary small text-truncate" title="{{ \App\Support\Demo::rapat()['judul'] }}">
                            <span class="nav-link-icon"><i class="ti ti-calendar-event" aria-hidden="true"></i></span>
                            <span class="nav-link-title">{{ \App\Support\Demo::rapat()['judul'] }}</span>
                        </span>
                    </li>

                    @foreach (config('menu.'.auth()->user()->role, []) as $group)
                        <li class="nav-item erat-nav-section mt-3">
                            <span class="nav-link text-secondary small text-uppercase fw-bold">{{ $group['label'] }}</span>
                        </li>
                        @foreach ($group['items'] as $item)
                            @php($itemActive = request()->routeIs(...($item['active'] ?? [$item['route']])))
                            {{-- Submenu dengan parameter (mis. /laporan/{bagian}) hanya aktif bila segmennya cocok. --}}
                            @if (! empty($item['params']) && $itemActive)
                                @php($itemActive = collect($item['params'])->every(fn ($nilai, $nama) => request()->route($nama) === (string) $nilai))
                            @endif

                            @if (! empty($item['children']))
                                <li class="nav-item dropdown {{ $itemActive ? 'active' : '' }}">
                                    <a class="nav-link dropdown-toggle" href="#navbar-laporan" data-bs-toggle="dropdown" data-bs-auto-close="outside" role="button" aria-expanded="false">
                                        <span class="nav-link-icon"><i class="ti ti-{{ $item['icon'] }}"></i></span>
                                        <span class="nav-link-title">{{ $item['label'] }}</span>
                                    </a>
                                    <div class="dropdown-menu">
                                        @foreach ($item['children'] as $anak)
                                            @php($anakActive = request()->routeIs(...($anak['active'] ?? [$anak['route']])))
                                            @if (! empty($anak['params']) && $anakActive)
                                                @php($anakActive = collect($anak['params'])->every(fn ($nilai, $nama) => request()->route($nama) === (string) $nilai))
                                            @endif
                                            <a class="dropdown-item {{ $anakActive ? 'active' : '' }}" href="{{ route($anak['route'], $anak['params'] ?? []) }}">
                                                {{ $anak['label'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                </li>
                            @else
                                <li class="nav-item {{ $itemActive ? 'active' : '' }}">
                                    <a class="nav-link" href="{{ route($item['route'], $item['params'] ?? []) }}">
                                        <span class="nav-link-icon"><i class="ti ti-{{ $item['icon'] }}"></i></span>
                                        <span class="nav-link-title">{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    @endforeach
                </ul>
            </nav>
        </div>
    </aside>

    <div class="page-wrapper">
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <div class="page-pretitle">@yield('pretitle', ucfirst(auth()->user()->role))</div>
                        <h2 class="page-title">@yield('title', 'Dashboard')</h2>
                    </div>
                    @hasSection('actions')
                        <div class="col-12 col-md-auto ms-md-auto d-print-none">
                            <div class="btn-list">@yield('actions')</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <main id="konten-utama" class="page-body" tabindex="-1">
            <div class="container-xl">
                @yield('content')
            </div>
        </main>

        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl">
                <div class="row text-center align-items-center">
                    <div class="col-12 text-secondary small">
                        eRAT — Manajemen rapat Koperasi Kredit Rukun. Seluruh angka berasal dari database.
                    </div>
                </div>
            </div>
        </footer>
    </div>
</div>

@php($menuBawah = collect(config('menu.'.auth()->user()->role, []))->flatMap(fn ($grup) => $grup['items'])->reject(fn ($item) => isset($item['params'])))
<nav class="erat-bottom-nav d-lg-none d-print-none" aria-label="Menu utama">
    <div class="erat-bottom-nav-scroll">
        @foreach ($menuBawah as $item)
            @php($bawahActive = request()->routeIs(...($item['active'] ?? [$item['route']])))
            <a href="{{ route($item['route']) }}" class="erat-bottom-nav-item {{ $bawahActive ? 'active' : '' }}"
               title="{{ $item['label'] }}" @if ($bawahActive) aria-current="page" @endif>
                <span class="erat-bottom-nav-icon"><i class="ti ti-{{ $item['icon'] }}" aria-hidden="true"></i></span>
                <span class="erat-bottom-nav-label">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>

<script src="{{ asset('vendor/tabler/tabler.min.js') }}?v={{ filemtime(public_path('vendor/tabler/tabler.min.js')) }}"></script>
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>
</body>
</html>
