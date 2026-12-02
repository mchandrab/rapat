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
@endsection
