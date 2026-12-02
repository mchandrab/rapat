@extends('layouts.app')

@php($pengguna = auth()->user())

@section('title', 'Akun')
@section('pretitle', 'Profil')

@section('content')
    <div class="mx-auto" style="max-width: 640px">
        <div class="card mb-3">
            <div class="card-body text-center">
                <span class="avatar avatar-xl bg-primary-lt text-primary fw-bold mb-3">{{ strtoupper(substr($pengguna->name, 0, 1)) }}</span>
                <h2 class="mb-1">{{ $pengguna->name }}</h2>
                <div class="text-secondary">{{ ucfirst($pengguna->role) }}</div>
                <span class="badge {{ $pengguna->active ? 'bg-green-lt text-green' : 'bg-red-lt text-red' }} mt-2">
                    {{ $pengguna->active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
            <div class="list-group list-group-flush">
                <div class="list-group-item d-flex justify-content-between"><span class="text-secondary">Username</span><b>{{ $pengguna->username }}</b></div>
                <div class="list-group-item d-flex justify-content-between"><span class="text-secondary">Peran</span><b>{{ ucfirst($pengguna->role) }}</b></div>
            </div>
        </div>

        @if ($pengguna->role === 'scanner')
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Kebijakan koneksi</h3></div>
                <div class="card-body">
                    <p class="mb-2">
                        <b>Aplikasi berjalan online saja (D-032).</b> Saat koneksi putus, pemindaian dihentikan total:
                        tidak ada antrean offline, tidak ada pembayaran tunai, dan tidak ada pencatatan manual sebagai pengganti.
                    </p>
                    <ul class="ps-3 mb-0 text-secondary small">
                        <li class="mb-1">Tombol <b>Catat Presensi</b> nonaktif dan muncul peringatan merah di halaman Scan QR.</li>
                        <li class="mb-1">Tidak ada uang yang boleh diserahkan; arahkan peserta ke Scanner lain yang online.</li>
                        <li>Setelah koneksi kembali, periksa <b>Kas Saya</b> lalu lanjutkan pemindaian.</li>
                    </ul>
                </div>
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Tampilan</h3></div>
            <div class="card-body d-flex align-items-center justify-content-between gap-3">
                <div>
                    <div>Tema aplikasi</div>
                    <div class="text-secondary small">Pilihan disimpan di perangkat ini.</div>
                </div>
                <button type="button" class="btn btn-outline-secondary" data-theme-toggle>
                    <i class="ti ti-moon theme-icon-light" aria-hidden="true"></i>
                    <i class="ti ti-sun theme-icon-dark" aria-hidden="true"></i>
                    Ganti tema
                </button>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Sesi</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="ti ti-logout me-1"></i>Keluar</button>
                </form>
            </div>
            <div class="card-footer text-secondary small">
                Data identitas hanya dapat diubah Admin melalui menu Pengaturan → Pengguna.
            </div>
        </div>
    </div>
@endsection
