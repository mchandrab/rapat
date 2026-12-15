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

    // Dashboard Scanner: status rapat untuk lencana dan log registrasi terbaru.
    $lencanaStatus = match ($rapatModel?->status) {
        \App\Models\Rapat::BERLANGSUNG => 'bg-green-lt text-green',
        \App\Models\Rapat::SELESAI => 'bg-azure-lt text-azure',
        \App\Models\Rapat::DIBATALKAN => 'bg-red-lt text-red',
        default => 'bg-yellow-lt text-yellow',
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

@section('content')
    @if (in_array($role, ['helpdesk', 'keuangan'], true))
        @include('partials.rapat-ringkas')
    @endif

    @if ($role === 'admin')
        <div class="alert alert-info">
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
                    <div class="card">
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
                    <div class="card">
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
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h3 class="mb-0">Kategori Kehadiran</h3>
            <span class="text-secondary small">Target {{ $kuorum['target'] ?? 0 }} anggota</span>
        </div>

        <div class="row row-cards mb-3">
            @foreach ([
                ['Hadir Fisik', $kuorum['hadir'] ?? 0, 'user-check', 'bg-green-lt text-green'],
                ['Target Kuorum', $kuorum['target'] ?? 0, 'target', 'bg-azure-lt text-azure'],
                ['Luar Biasa', $kuorum['hadir_luar_biasa'] ?? 0, 'users-group', 'bg-indigo-lt text-indigo'],
                ['Belum Hadir', $kuorum['kekurangan'] ?? 0, 'user-off', 'bg-orange-lt text-orange'],
            ] as [$label, $value, $icon, $tone])
                <div class="col-sm-6 col-lg-3">
                    <div class="card">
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
                    <div class="card-header">
                        <h3 class="card-title">Progres Kuorum</h3>
                        <div class="card-actions">
                            <span class="badge {{ $lencanaStatus }}">{{ $rapatModel?->labelStatus() ?? 'Belum ada rapat' }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Total anggota hadir fisik</span>
                            <span class="text-secondary">{{ $kuorum['hadir'] ?? 0 }} dari {{ $kuorum['target'] ?? 0 }} peserta</span>
                        </div>
                        <div class="progress mb-2" role="progressbar" aria-label="Kehadiran terhadap target kuorum"
                             aria-valuenow="{{ $kuorum['hadir'] ?? 0 }}" aria-valuemin="0" aria-valuemax="{{ $kuorum['target'] ?? 0 }}">
                            <div class="progress-bar {{ ($kuorum['tercapai'] ?? false) ? 'bg-green' : 'bg-primary' }}" style="width: {{ $persenTarget }}%"></div>
                        </div>
                        <div class="text-secondary small mb-3">
                            {{ $persenTarget }}% — Kuorum {{ ($kuorum['tercapai'] ?? false) ? 'tercapai' : 'belum tercapai' }}.
                            Kategori kehadiran dihitung dari anggota biasa aktif.
                        </div>

                        <div class="datagrid">
                            <div class="datagrid-item">
                                <div class="datagrid-title">Rapat</div>
                                <div class="datagrid-content">{{ $rapatModel?->judul ?? 'Belum ada rapat yang disiapkan Admin' }}</div>
                            </div>
                            @if ($rapatModel !== null)
                                <div class="datagrid-item">
                                    <div class="datagrid-title">Jam presensi</div>
                                    <div class="datagrid-content">{{ $rapatModel->jam_mulai_presensi }} WIB</div>
                                </div>
                                <div class="datagrid-item">
                                    <div class="datagrid-title">Mode presensi</div>
                                    <div class="datagrid-content">{{ $rapatModel->labelModePresensi() }}</div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="card-footer d-flex flex-column flex-sm-row gap-2">
                        @if ($rapatModel?->presensiDibuka())
                            <a href="{{ route('scan') }}" class="btn btn-primary btn-lg flex-fill">
                                <i class="ti ti-qrcode me-1" aria-hidden="true"></i>Scan QR Peserta eRAT
                            </a>
                        @else
                            <span class="btn btn-lg flex-fill disabled" aria-disabled="true">
                                <i class="ti ti-lock me-1" aria-hidden="true"></i>Presensi belum dibuka Admin
                            </span>
                        @endif
                        <a href="{{ route('kas-saya') }}" class="btn btn-outline-primary btn-lg flex-fill">
                            <i class="ti ti-wallet me-1" aria-hidden="true"></i>Kas Saya
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Sisa Kas Saya</h3></div>
                    <div class="card-body">
                        <div class="h1 mb-1">{{ $kasSaya === null ? '—' : Demo::rupiah($kasSaya->sisa()) }}</div>
                        <div class="text-secondary small">
                            {{ $kasSaya === null ? 'Kas awal belum dialokasikan Keuangan.' : 'Sisa kas yang dapat dipakai memindai.' }}
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="{{ route('kas-saya') }}" class="btn btn-outline-secondary w-100">Buka Kas Saya</a>
                    </div>
                </div>

                {{-- Kas hanya muncul sebagai peringatan; rincian lengkap ada di halaman Kas Saya. --}}
                @if ($rapatModel !== null && ($kasSaya === null
                    || $kasSaya->status === \App\Models\KasScanner::MENUNGGU
                    || ($kasSaya->status === \App\Models\KasScanner::AKTIF && $kasSaya->sisa() < $rapatModel->batasPeringatan())))
                    <div class="alert {{ $kasSaya === null ? 'alert-info' : 'alert-warning' }} mt-3 mb-0">
                        <div class="d-flex gap-2">
                            <i class="ti {{ $kasSaya === null ? 'ti-info-circle' : 'ti-alert-triangle' }} mt-1" aria-hidden="true"></i>
                            <div>
                                @if ($kasSaya === null)
                                    Kas awal belum dialokasikan Keuangan — presensi yang memerlukan pembayaran ditolak.
                                @elseif ($kasSaya->status === \App\Models\KasScanner::MENUNGGU)
                                    Kas sudah diserahkan. Hitung dan konfirmasi penerimaan di Kas Saya.
                                @else
                                    Kas menipis: sisa {{ Demo::rupiah($kasSaya->sisa()) }}. Arahkan anggota ke Scanner lain bila habis.
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Log registrasi terbaru pada rapat ini. --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Log Registrasi Terbaru</h3>
                        <div class="card-actions text-secondary small">{{ $jumlahRegistrasi }} tercatat</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table mb-0">
                            <thead>
                                <tr>
                                    <th>Anggota</th>
                                    <th>NBA</th>
                                    <th>Jenis</th>
                                    <th class="text-end">Jam datang</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($registrasi as $presensi)
                                    @php
                                        $anggota = $presensi->peserta?->anggota;
                                        $luarBiasa = $anggota?->jenis_anggota === 'luar_biasa';
                                    @endphp
                                    <tr>
                                        <td>{{ $anggota?->nama ?? 'Anggota tidak ditemukan' }}</td>
                                        <td class="text-secondary font-monospace">{{ $anggota?->nbaTampil() ?? '—' }}</td>
                                        <td>
                                            <span class="badge {{ $luarBiasa ? 'bg-orange-lt text-orange' : 'bg-azure-lt text-azure' }}">
                                                {{ $luarBiasa ? 'Luar Biasa' : 'Biasa' }}
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">{{ $presensi->datang_at?->format('H:i') }} WIB</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-secondary py-4">Belum ada registrasi pada rapat ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($role === 'keuangan')
        <div class="row row-cards mb-3">
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="subheader">Total Kas Awal</div>
                    <div class="h1 mb-0">{{ Demo::rupiah((float) $kas->sum('kas_awal')) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="subheader">Terbayar</div>
                    <div class="h1 mb-0">{{ Demo::rupiah($totalTerbayar) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="subheader">Sisa Tercatat</div>
                    <div class="h1 mb-0">{{ Demo::rupiah($kas->sum(fn ($row) => $row->sisa())) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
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
