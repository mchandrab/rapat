@extends('layouts.app')

@use('App\Support\Demo')
@use('App\Support\Nba')
@use('App\Services\Kuorum')

@php
    $role = auth()->user()->role;
    $rapatModel = \App\Models\Rapat::query()->latest('id')->first();
    $rapat = Demo::rapat();
    // Dashboard hanya butuh jumlah per status, bukan seluruh baris peserta.
    $statusPeserta = $rapatModel === null ? collect() : $rapatModel->peserta()
        ->selectRaw('status_verifikasi, count(*) as jumlah')
        ->groupBy('status_verifikasi')
        ->pluck('jumlah', 'status_verifikasi');
    $jumlahPeserta = (int) $statusPeserta->sum();
    $hitungPeserta = fn (string $status): int => (int) ($statusPeserta[$status] ?? 0);
    // Antrean Helpdesk dibatasi 50 baris; sisanya lewat halaman Verifikasi.
    $antrean = $role === 'helpdesk' && $rapatModel !== null
        ? $rapatModel->peserta()->with('anggota')->where('status_verifikasi', 'pending')->latest('id')->limit(50)->get()
        : collect();
    $undanganGagal = $rapatModel?->id === null ? 0 : \App\Models\LogUndangan::query()
        ->where('rapat_id', $rapatModel->id)
        ->where('status', \App\Models\LogUndangan::GAGAL)
        ->count();
    $kas = $rapatModel?->id === null ? collect() : \App\Models\KasScanner::query()
        ->with('scanner')
        ->withSum('pembayaran as terbayar_total', 'nominal')
        ->where('rapat_id', $rapatModel->id)
        ->orderBy('id')
        ->get();
    $kasSaya = $kas->firstWhere('scanner_user_id', auth()->id());
    $kuorum = $rapatModel === null ? null : (new Kuorum)->hitung($rapatModel);
    $totalTerbayar = (float) $kas->sum(fn ($row) => (float) ($row->terbayar_total ?? 0));
    $aktivitas = \App\Models\LogAudit::query()->with('aktor')->latest('id')->limit(5)->get();

    // Dashboard Scanner (Material 3): tanggal Indonesia, chip sisa kas, status hero, dan log registrasi.
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hariIni = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][now()->dayOfWeek]
        .', '.now()->format('j').' '.$bulan[now()->month - 1].' '.now()->year;
    $statusHero = match ($rapatModel?->status) {
        \App\Models\Rapat::BERLANGSUNG => 'is-live',
        \App\Models\Rapat::SELESAI => 'is-done',
        \App\Models\Rapat::DIBATALKAN => 'is-off',
        default => 'is-wait',
    };
    $registrasi = $role !== 'scanner' || $rapatModel === null ? collect() : \App\Models\Presensi::query()
        ->with('peserta.anggota')
        ->whereHas('peserta', fn ($q) => $q->where('rapat_id', $rapatModel->id))
        ->orderByDesc('datang_at')
        ->orderByDesc('id')
        ->limit(5)
        ->get();
    $jumlahRegistrasi = $role !== 'scanner' || $rapatModel === null ? 0 : \App\Models\Presensi::query()
        ->whereHas('peserta', fn ($q) => $q->where('rapat_id', $rapatModel->id))
        ->count();
    $persenTarget = (int) ($kuorum['target'] ?? 0) === 0
        ? 0.0
        : min(100.0, round($kuorum['hadir'] / $kuorum['target'] * 100, 1));
@endphp

@section('title', 'Dashboard')
@section('pretitle', ucfirst($role))
@section('body-class', $role === 'scanner' ? 'erat-halaman-m3' : '')

@section('content')
    @if (in_array($role, ['helpdesk', 'keuangan'], true))
        @include('partials.rapat-ringkas')
    @endif

    @if ($role === 'admin')
        <div class="alert alert-info erat-status-banner">
            <i class="ti ti-info-circle me-1"></i>
            <b>{{ $rapat['judul'] }}</b> berada pada tahap <b>{{ $rapat['status'] }}</b>.
            Jam mulai presensi ({{ $rapat['jam_presensi'] }}) diatur terpisah dari jam mulai acara ({{ $rapat['jam_rat'] }}).
        </div>

        <div class="row row-cards mb-3">
            @foreach ([
                ['Data Anggota', (string) \App\Models\Anggota::query()->count(), 'users', 'bg-blue-lt text-blue'],
                ['Peserta Verified', $hitungPeserta('verified').' / '.$jumlahPeserta, 'checks', 'bg-green-lt text-green'],
                ['Menunggu Verifikasi', $hitungPeserta('pending'), 'clock', 'bg-yellow-lt text-yellow'],
                ['Kuorum', $kuorum === null ? '0 / 0' : $kuorum['hadir'].' / '.$kuorum['target'], 'users-group', 'bg-azure-lt text-azure'],
            ] as [$label, $value, $icon, $tone])
                <div class="col-sm-6 col-lg-3">
                    <div class="card erat-metric-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="subheader">{{ $label }}</div>
                                <span class="avatar avatar-sm rounded {{ $tone }}"><i class="ti ti-{{ $icon }}"></i></span>
                            </div>
                            <div class="h1 mb-0">{{ $value }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row row-cards">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Perkembangan Verifikasi Undangan</h3></div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Keputusan verifikasi anggota</span>
                            <span class="text-secondary">{{ $hitungPeserta('verified') }} dari {{ $jumlahPeserta }} peserta</span>
                        </div>
                        <div class="progress mb-3">
                            <div class="progress-bar bg-primary" style="width: {{ round($hitungPeserta('verified') / max($jumlahPeserta, 1) * 100) }}%"></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-4">
                                <div class="text-secondary small">Verified</div>
                                <div class="h2 mb-0">{{ $hitungPeserta('verified') }}</div>
                            </div>
                            <div class="col-4">
                                <div class="text-secondary small">Pending</div>
                                <div class="h2 mb-0">{{ $hitungPeserta('pending') }}</div>
                            </div>
                            <div class="col-4">
                                <div class="text-secondary small">Rejected</div>
                                <div class="h2 mb-0">{{ $hitungPeserta('rejected') }}</div>
                            </div>
                        </div>
                        <div class="text-secondary small mt-3">
                            Hanya peserta <b>Verified</b> yang menerima QR unik untuk rapat ini.
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <span class="text-secondary small">Verifikasi dibuka H-30 sampai H-7.</span>
                        <a href="{{ route('verifikasi.index') }}" class="btn btn-outline-primary btn-sm">Buka Verifikasi</a>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header"><h3 class="card-title">Aktivitas Terakhir</h3></div>
                    <div class="table-responsive">
                        <table class="table table-vcenter mb-0">
                            <tbody>
                                @forelse ($aktivitas as $log)
                                    <tr>
                                        <td class="text-secondary text-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                        <td>{{ ucfirst($log->aksi) }} {{ $log->entitas }}</td>
                                        <td class="text-secondary">{{ $log->aktor?->name ?? 'Sistem' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-secondary">Belum ada aktivitas tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Informasi Rapat</h3></div>
                    <div class="card-body">
                        <div class="text-secondary small">Acuan saldo {{ $rapat['tanggal_acuan'] }}</div>
                        <h3 class="mb-3">{{ $rapat['judul'] }}</h3>
                        @foreach ([
                            'Tanggal' => $rapat['tgl_rapat'],
                            'Lokasi' => $rapat['lokasi'],
                            'Alamat' => $rapat['alamat_lokasi'] ?: 'Belum diisi',
                            'Mulai presensi' => $rapat['jam_presensi'],
                            'Mulai acara' => $rapat['jam_rat'],
                            'Mode presensi' => $rapat['mode_presensi'],
                            'Transport dasar' => Demo::rupiah($rapat['transport_dasar']),
                            'Toleransi' => $rapat['toleransi_menit'].' menit',
                        ] as $label => $value)
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span class="text-secondary">{{ $label }}</span>
                                <b class="text-end">{{ $value }}</b>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-secondary">Status</span>
                            <span class="badge bg-yellow-lt text-yellow">{{ $rapat['status'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($role === 'helpdesk')
        <div class="row row-cards mb-3">
            @foreach ([
                ['Antrean Verifikasi', $hitungPeserta('pending'), 'clock', 'bg-yellow-lt text-yellow'],
                ['Verified Hari Ini', $hitungPeserta('verified'), 'checks', 'bg-green-lt text-green'],
                ['Undangan Gagal', $undanganGagal, 'alert-triangle', 'bg-red-lt text-red'],
            ] as [$label, $value, $icon, $tone])
                <div class="col-sm-6 col-lg-4">
                    <div class="card erat-metric-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="subheader">{{ $label }}</div>
                                <span class="avatar avatar-sm rounded {{ $tone }}"><i class="ti ti-{{ $icon }}"></i></span>
                            </div>
                            <div class="h1 mb-0">{{ $value }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Antrean pelayanan hari ini</h3>
                <div class="card-actions">
                    <a href="{{ route('verifikasi.index') }}" class="btn btn-primary btn-sm">Cari & verifikasi</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter mb-0">
                    <thead><tr><th>Anggota</th><th>Kelayakan</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($antrean as $row)
                            <tr>
                                <td>
                                    <div>{{ $row->anggota?->nama ?? '—' }}</div>
                                    <div class="text-secondary small">{{ $row->anggota ? $row->anggota->nbaTampil() : '—' }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $row->hasil_kelayakan === 'layak' ? 'bg-green-lt text-green' : 'bg-red-lt text-red' }}">{{ $row->labelHasil() }}</span>
                                </td>
                                <td><span class="badge bg-yellow-lt text-yellow">{{ $row->labelStatus() }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-secondary">Belum ada peserta menunggu verifikasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($role === 'scanner')
        <div class="erat-m3 erat-m3-dash mx-auto">
            {{-- Sapaan: pola header aplikasi mobile Material 3. --}}
            <div class="erat-m3-sapa">
                <div>
                    <p class="erat-m3-tanggal">{{ $hariIni }}</p>
                    <h2 class="erat-m3-halo">Halo, {{ auth()->user()->name }} 👋</h2>
                    <span class="erat-m3-pill">
                        <i class="ti ti-id-badge" aria-hidden="true"></i>Petugas Scanner
                    </span>
                </div>
                <a href="{{ route('kas-saya') }}" class="erat-m3-info">
                    <span class="erat-m3-info-ikon"><i class="ti ti-wallet" aria-hidden="true"></i></span>
                    <span class="erat-m3-info-teks">
                        <span class="erat-m3-info-label">Sisa kas saya</span>
                        <span class="erat-m3-info-nilai">{{ $kasSaya === null ? '—' : Demo::rupiah($kasSaya->sisa()) }}</span>
                    </span>
                </a>
            </div>

            {{-- Kartu status kuorum hari ini. --}}
            <div class="erat-m3-hero">
                <span class="erat-m3-orb erat-m3-orb-a" aria-hidden="true"></span>
                <span class="erat-m3-orb erat-m3-orb-b" aria-hidden="true"></span>

                <div class="erat-m3-hero-top">
                    <span class="erat-m3-hero-label">
                        <i class="ti ti-users" aria-hidden="true"></i>
                        Statistik Kuorum eRAT {{ $rapatModel?->tgl_rapat->year ?? now()->year }}
                    </span>
                    <span class="erat-m3-status {{ $statusHero }}">{{ $rapatModel?->labelStatus() ?? 'Belum ada rapat' }}</span>
                </div>

                <div class="erat-m3-hero-utama">
                    <p class="erat-m3-hero-ket">Total Anggota Hadir Fisik</p>
                    <div class="erat-m3-hero-angka">
                        <span class="erat-m3-hero-besar">{{ $kuorum['hadir'] ?? 0 }}</span>
                        <span class="erat-m3-hero-target">/ {{ $kuorum['target'] ?? 0 }} Peserta</span>
                    </div>
                    <div class="erat-m3-bar" role="progressbar" aria-valuenow="{{ $kuorum['hadir'] ?? 0 }}"
                         aria-valuemin="0" aria-valuemax="{{ $kuorum['target'] ?? 0 }}" aria-label="Kehadiran terhadap target kuorum">
                        <div class="erat-m3-bar-isi" style="width: {{ $persenTarget }}%"></div>
                    </div>
                    <p class="erat-m3-hero-persen">{{ $persenTarget }}% — Kuorum {{ ($kuorum['tercapai'] ?? false) ? 'tercapai' : 'belum tercapai' }}</p>
                </div>

                {{-- Konteks rapat + nama lengkap mode presensi yang berlaku. --}}
                <div class="erat-m3-hero-meta">
                    <p class="fw-semibold">{{ $rapatModel?->judul ?? 'Belum ada rapat yang disiapkan Admin' }}</p>
                    @if ($rapatModel !== null)
                        <p>
                            <i class="ti ti-clock" aria-hidden="true"></i>
                            Presensi {{ $rapatModel->jam_mulai_presensi }} WIB · {{ $rapatModel->labelModePresensi() }}
                        </p>
                    @endif
                </div>

                @if ($rapatModel?->presensiDibuka())
                    <a href="{{ route('scan') }}" class="erat-m3-cta">
                        <i class="ti ti-qrcode" aria-hidden="true"></i>Scan QR Peserta eRAT
                    </a>
                @else
                    <span class="erat-m3-cta is-mati" aria-disabled="true">
                        <i class="ti ti-lock" aria-hidden="true"></i>Presensi belum dibuka Admin
                    </span>
                @endif
            </div>

            {{-- Kas hanya muncul sebagai peringatan; rincian lengkap ada di halaman Kas Saya. --}}
            @if ($rapatModel !== null && ($kasSaya === null
                || $kasSaya->status === \App\Models\KasScanner::MENUNGGU
                || ($kasSaya->status === \App\Models\KasScanner::AKTIF && $kasSaya->sisa() < $rapatModel->batasPeringatan())))
                <a href="{{ route('kas-saya') }}" class="erat-m3-notif {{ $kasSaya === null ? 'is-netral' : 'is-warning' }}">
                    <i class="ti {{ $kasSaya === null ? 'ti-info-circle' : 'ti-alert-triangle' }}" aria-hidden="true"></i>
                    <span>
                        @if ($kasSaya === null)
                            Kas awal belum dialokasikan Keuangan — presensi yang memerlukan pembayaran ditolak.
                        @elseif ($kasSaya->status === \App\Models\KasScanner::MENUNGGU)
                            Kas sudah diserahkan. Hitung dan konfirmasi penerimaan di Kas Saya.
                        @else
                            Kas menipis: sisa {{ Demo::rupiah($kasSaya->sisa()) }}. Arahkan anggota ke Scanner lain bila habis.
                        @endif
                    </span>
                </a>
            @endif

            {{-- Ringkasan kategori kehadiran. --}}
            <div class="erat-m3-card">
                <div class="erat-m3-card-head">
                    <h3>Kategori Kehadiran</h3>
                    <span>Target {{ $kuorum['target'] ?? 0 }} Anggota</span>
                </div>
                <div class="erat-m3-cats">
                    <div class="erat-m3-cat">
                        <span class="erat-m3-cat-ikon is-biru"><i class="ti ti-user-check" aria-hidden="true"></i></span>
                        <p class="erat-m3-cat-angka">{{ $kuorum['hadir'] ?? 0 }}</p>
                        <p class="erat-m3-cat-label">Anggota Biasa</p>
                    </div>
                    <div class="erat-m3-cat">
                        <span class="erat-m3-cat-ikon is-indigo"><i class="ti ti-users-group" aria-hidden="true"></i></span>
                        <p class="erat-m3-cat-angka">{{ $kuorum['hadir_luar_biasa'] ?? 0 }}</p>
                        <p class="erat-m3-cat-label">Luar Biasa</p>
                    </div>
                    <div class="erat-m3-cat">
                        <span class="erat-m3-cat-ikon is-oranye"><i class="ti ti-user-off" aria-hidden="true"></i></span>
                        <p class="erat-m3-cat-angka">{{ $kuorum['kekurangan'] ?? 0 }}</p>
                        <p class="erat-m3-cat-label">Belum Hadir</p>
                    </div>
                </div>
            </div>

            {{-- Log registrasi terbaru pada rapat ini. --}}
            <div class="erat-m3-log">
                <div class="erat-m3-log-head">
                    <h3>Log Registrasi Terbaru</h3>
                    <span>{{ $jumlahRegistrasi }} tercatat</span>
                </div>
                <div class="erat-m3-log-list">
                    @forelse ($registrasi as $presensi)
                        @php
                            $anggota = $presensi->peserta?->anggota;
                            $luarBiasa = $anggota?->jenis_anggota === 'luar_biasa';
                        @endphp
                        <div class="erat-m3-row">
                            <div class="erat-m3-row-kiri">
                                <span class="erat-m3-row-ikon {{ $luarBiasa ? 'is-oranye' : '' }}">
                                    <i class="ti ti-user-check" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <p class="erat-m3-row-nama text-truncate">{{ $anggota?->nama ?? 'Anggota tidak ditemukan' }}</p>
                                    <p class="erat-m3-row-sub">{{ $anggota?->nbaTampil() ?? '—' }}</p>
                                </div>
                            </div>
                            <div class="erat-m3-row-kanan">
                                <p class="erat-m3-row-jam">{{ $presensi->datang_at?->format('H:i') }} WIB</p>
                                <span class="erat-m3-row-badge {{ $luarBiasa ? 'is-oranye' : '' }}">{{ $luarBiasa ? 'Luar Biasa' : 'Biasa' }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="erat-m3-kosong">
                            <i class="ti ti-inbox" aria-hidden="true"></i>
                            <p>Belum ada registrasi pada rapat ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if ($role === 'keuangan')
        <div class="row row-cards mb-3">
            <div class="col-sm-6 col-lg-3">
                <div class="card erat-metric-card"><div class="card-body">
                    <div class="subheader">Total Kas Awal</div>
                    <div class="h1 mb-0">{{ Demo::rupiah((float) $kas->sum('kas_awal')) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card erat-metric-card"><div class="card-body">
                    <div class="subheader">Terbayar</div>
                    <div class="h1 mb-0">{{ Demo::rupiah($totalTerbayar) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card erat-metric-card"><div class="card-body">
                    <div class="subheader">Sisa Tercatat</div>
                    <div class="h1 mb-0">{{ Demo::rupiah($kas->sum(fn ($row) => $row->sisa())) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card erat-metric-card"><div class="card-body">
                    <div class="subheader">Scanner Menerima Kas</div>
                    <div class="h1 mb-0">{{ $kas->count() }}</div>
                </div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Kas per akun Scanner</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter mb-0">
                    <thead><tr><th>Scanner</th><th class="text-end">Kas Awal</th><th class="text-end">Dibayarkan</th><th class="text-end">Sisa</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($kas as $row)
                            <tr>
                                <td>{{ $row->scanner?->name ?? '—' }}</td>
                                <td class="text-end text-nowrap">{{ Demo::rupiah((float) $row->kas_awal) }}</td>
                                <td class="text-end text-nowrap">{{ Demo::rupiah((float) ($row->terbayar_total ?? 0)) }}</td>
                                <td class="text-end text-nowrap fw-bold">{{ Demo::rupiah($row->sisa()) }}</td>
                                <td>
                                    <span class="badge {{ $row->status === \App\Models\KasScanner::AKTIF ? 'bg-green-lt text-green' : 'bg-secondary-lt text-secondary' }}">{{ $row->labelStatus() }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada kas Scanner dialokasikan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer text-secondary small">Kas terikat ke akun Scanner, bukan meja. Tidak ada top-up atau transfer antar-Scanner.</div>
        </div>
    @endif
@endsection
