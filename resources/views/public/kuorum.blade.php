@extends('layouts.guest')

@section('title', 'Papan Kuorum')
@section('container-class', 'container-xl')
@section('body-class', 'erat-quorum-page')

@section('content')
    <div class="erat-quorum-stage">
        <header class="erat-quorum-head">
            <div class="erat-quorum-brand">
                <span class="erat-quorum-logo" aria-hidden="true">
                    <i class="ti ti-users-group"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="erat-quorum-kicker">Progres Kuorum eRAT</h1>
                    <p class="erat-quorum-org">Koperasi Kredit Rukun</p>
                </div>
            </div>
            <span class="erat-quorum-live">
                <span class="erat-live-dot" aria-hidden="true"></span> Live
            </span>
        </header>

        <livewire:kuorum-ringkas />

        <p class="text-center text-secondary small mt-4 mb-0">
            <i class="ti ti-shield-lock me-1" aria-hidden="true"></i>
            Hanya data agregat yang ditampilkan. Tidak ada data pribadi peserta pada halaman ini.
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>
    <script>
        // Confetti sekali saat kuorum pertama kali terpenuhi; angka tetap dari server.
        (() => {
            const papan = document.querySelector('.erat-quorum-public.is-terpenuhi');
            if (!papan || typeof window.confetti !== 'function') return;
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            window.confetti({
                particleCount: 70,
                spread: 75,
                origin: { y: 0.55 },
                colors: ['#10B981', '#38BDF8', '#2563EB', '#FFFFFF'],
                disableForReducedMotion: true,
            });
            const toast = papan.querySelector('[data-erat-toast]');
            if (toast) {
                toast.hidden = false;
                setTimeout(() => { toast.hidden = true; }, 4000);
            }
        })();
    </script>
@endsection
