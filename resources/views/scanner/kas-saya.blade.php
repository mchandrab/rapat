@extends('layouts.app')

@use('App\Models\KasScanner')
@use('App\Support\Demo')

@php
    $rapat = \App\Models\Rapat::query()->latest('id')->first();
    $kas = $rapat === null ? null : $rapat->kas()->where('scanner_user_id', auth()->id())->first();
    $pembayaran = $kas === null ? collect() : $kas->pembayaran()->with('peserta.anggota')->latest('id')->paginate(25);
@endphp

@section('title', 'Kas Saya')
@section('pretitle', 'Presensi')

@section('content')
    <div class="row row-cards mb-3">
        <div class="col-sm-6 col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="subheader">Sisa Kas Tersedia</div>
                        <span class="avatar avatar-sm rounded bg-green-lt text-green"><i class="ti ti-wallet"></i></span>
                    </div>
                    <div class="h1 mb-0">{{ Demo::rupiah($kas === null ? 0 : $kas->sisa()) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="subheader">Kas Awal</div>
                        <span class="avatar avatar-sm rounded bg-azure-lt text-azure"><i class="ti ti-cash"></i></span>
                    </div>
                    <div class="h1 mb-0">{{ Demo::rupiah($kas === null ? 0 : (float) $kas->kas_awal) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="subheader">Terpakai</div>
                        <span class="avatar avatar-sm rounded bg-orange-lt text-orange"><i class="ti ti-receipt"></i></span>
                    </div>
                    <div class="h1 mb-0">{{ Demo::rupiah($kas === null ? 0 : $kas->terbayar()) }}</div>
                </div>
            </div>
        </div>
    </div>

    @if ($kas === null)
        <div class="alert alert-info">
            <i class="ti ti-info-circle me-1" aria-hidden="true"></i>
            Kas awal belum dialokasikan Keuangan. Presensi yang memerlukan pembayaran akan ditolak sampai kas
            diserahkan dan dikonfirmasi.
        </div>
    @endif

    @if ($kas !== null && $kas->status === KasScanner::MENUNGGU)
        <div class="alert alert-warning">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                <div class="flex-fill">
                    <i class="ti ti-cash me-1" aria-hidden="true"></i>
                    Uang kas sudah diserahkan Keuangan. Hitung dan pastikan nominalnya, lalu konfirmasi.
                </div>
                <form method="POST" action="{{ route('kas.terima') }}">
                    @csrf
                    <button type="submit" class="btn btn-warning btn-lg w-100">
                        <i class="ti ti-check me-1" aria-hidden="true"></i>Saya sudah menerima {{ Demo::rupiah((float) $kas->kas_awal) }}
                    </button>
                </form>
            </div>
        </div>
    @endif

    @if ($rapat !== null && $kas !== null && $kas->status === KasScanner::AKTIF && $kas->sisa() < $rapat->batasPeringatan())
        <div class="alert alert-warning">
            <i class="ti ti-alert-triangle me-1" aria-hidden="true"></i>
            Kas menipis: sisa {{ Demo::rupiah($kas->sisa()) }}. Arahkan anggota ke Scanner lain bila habis.
        </div>
    @endif

    @if ($kas !== null)
        <div class="row row-cards">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Rincian kas</h3>
                        <div class="card-actions">
                            <span class="badge {{ $kas->status === KasScanner::AKTIF ? 'bg-green-lt text-green' : 'bg-secondary-lt text-secondary' }}">
                                {{ $kas->labelStatus() }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="datagrid">
                            <div class="datagrid-item">
                                <div class="datagrid-title">Rapat</div>
                                <div class="datagrid-content">{{ $rapat?->judul ?? 'Belum ada rapat' }}</div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Diserahkan Keuangan</div>
                                <div class="datagrid-content">{{ $kas->diserahkan_pada?->format('d/m/Y H:i') ?? '—' }}</div>
                            </div>
                            <div class="datagrid-item">
                                <div class="datagrid-title">Diterima Scanner</div>
                                <div class="datagrid-content">{{ $kas->diterima_pada?->format('d/m/Y H:i') ?? '—' }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer text-secondary small">
                        Satu alokasi per rapat, tanpa top-up atau pinjam kas Scanner lain. Kas yang sudah ditutup Keuangan
                        tidak dapat dipakai memindai; penggantian Scanner memakai alokasi baru.
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Pembayaran yang saya serahkan</h3>
                        <div class="card-actions text-secondary small">{{ $pembayaran->total() }} transaksi</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table mb-0">
                            <thead>
                                <tr>
                                    <th>Anggota</th>
                                    <th>Nomor Buku Anggota</th>
                                    <th>Waktu</th>
                                    <th class="text-end">Nominal</th>
                                    <th class="text-end">Resi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pembayaran as $bayar)
                                    <tr>
                                        <td>{{ $bayar->peserta?->anggota?->nama ?? '—' }}</td>
                                        <td class="text-secondary font-monospace">{{ $bayar->peserta?->anggota?->nbaTampil() ?? '—' }}</td>
                                        <td class="text-secondary text-nowrap">{{ $bayar->dibayar_pada?->format('d/m/Y H:i') ?? '—' }}</td>
                                        <td class="text-end fw-bold text-nowrap">{{ Demo::rupiah((float) $bayar->nominal) }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('resi.show', $bayar->kode_resi) }}" target="_blank" rel="noopener">Resi</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-secondary py-4">Belum ada pembayaran transport dari kas ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($pembayaran->hasPages())
                        <div class="card-footer">{{ $pembayaran->links() }}</div>
                    @endif
                    <div class="card-footer text-secondary small">
                        Presensi bertransport Rp0 (hangus) tetap tercatat, tetapi tidak membuat baris pembayaran dan tidak
                        mengurangi kas.
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
