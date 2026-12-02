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
@section('body-class', 'erat-halaman-m3')

@section('content')
    <div class="erat-m3 erat-m3-kas mx-auto">
        {{-- Saldo kas: pola kartu mobile banking seperti referensi. --}}
        <div class="erat-m3-saldo">
            <span class="erat-m3-saldo-air" aria-hidden="true"><i class="ti ti-building-bank"></i></span>

            <div class="erat-m3-saldo-top">
                <div>
                    <p class="erat-m3-saldo-label">Kas Scanner</p>
                    <p class="erat-m3-saldo-sub">{{ $rapat?->judul ?? 'Belum ada rapat' }}</p>
                </div>
                <span class="erat-m3-status">
                    {{ $kas?->labelStatus() ?? 'Belum dialokasikan' }}
                </span>
            </div>

            <div class="erat-m3-saldo-utama">
                <p class="erat-m3-saldo-ket">Sisa kas tersedia</p>
                <p class="erat-m3-saldo-angka">{{ Demo::rupiah($kas === null ? 0 : $kas->sisa()) }}</p>
                <p class="erat-m3-saldo-info">
                    <i class="ti ti-info-circle" aria-hidden="true"></i>
                    {{ $kas === null
                        ? 'Kas awal belum dialokasikan Keuangan.'
                        : 'Kas awal '.Demo::rupiah((float) $kas->kas_awal).'. Satu alokasi per rapat, tanpa top-up atau pinjam kas Scanner lain.' }}
                </p>
            </div>

            <div class="erat-m3-saldo-grid">
                <div>
                    <p>Kas awal</p>
                    <p>{{ Demo::rupiah($kas === null ? 0 : (float) $kas->kas_awal) }}</p>
                </div>
                <div>
                    <p>Terpakai</p>
                    <p>{{ Demo::rupiah($kas === null ? 0 : $kas->terbayar()) }}</p>
                </div>
                <div>
                    <p>Sisa</p>
                    <p>{{ Demo::rupiah($kas === null ? 0 : $kas->sisa()) }}</p>
                </div>
            </div>
        </div>

        @if ($kas !== null && $kas->status === KasScanner::MENUNGGU)
            <div class="erat-m3-notif is-warning">
                <i class="ti ti-cash" aria-hidden="true"></i>
                <div>
                    <p>Uang kas sudah diserahkan Keuangan. Hitung dan pastikan nominalnya, lalu konfirmasi.</p>
                    <form method="POST" action="{{ route('kas.terima') }}">
                        @csrf
                        <button type="submit" class="erat-m3-cta is-kuning">
                            <i class="ti ti-check" aria-hidden="true"></i>Saya sudah menerima {{ Demo::rupiah((float) $kas->kas_awal) }}
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if ($rapat !== null && $kas !== null && $kas->status === KasScanner::AKTIF && $kas->sisa() < $rapat->batasPeringatan())
            <div class="erat-m3-notif is-warning">
                <i class="ti ti-alert-triangle" aria-hidden="true"></i>
                <span>Kas menipis: sisa {{ Demo::rupiah($kas->sisa()) }}. Arahkan anggota ke Scanner lain bila habis.</span>
            </div>
        @endif

        @if ($kas !== null)
            <div class="erat-m3-card">
                <div class="erat-m3-card-head">
                    <h3>Rincian kas</h3>
                </div>
                <div class="erat-m3-rincian">
                    <div>
                        <span>Diserahkan Keuangan</span>
                        <b>{{ $kas->diserahkan_pada?->format('d/m/Y H:i') ?? '—' }}</b>
                    </div>
                    <div>
                        <span>Diterima Scanner</span>
                        <b>{{ $kas->diterima_pada?->format('d/m/Y H:i') ?? '—' }}</b>
                    </div>
                </div>
                <p class="erat-m3-rincian-catatan">
                    Kas yang sudah ditutup Keuangan tidak dapat dipakai memindai. Penggantian Scanner memakai alokasi baru.
                </p>
            </div>

            <div class="erat-m3-log">
                <div class="erat-m3-log-head">
                    <h3>Pembayaran yang saya serahkan</h3>
                    <span>{{ $pembayaran->total() }} transaksi</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-vcenter card-table erat-m3-tabel">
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
                                    <td class="text-secondary">{{ $bayar->peserta?->anggota?->nbaTampil() ?? '—' }}</td>
                                    <td class="text-secondary">{{ $bayar->dibayar_pada?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="text-end fw-bold">{{ Demo::rupiah((float) $bayar->nominal) }}</td>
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
                    <div class="erat-m3-paginasi">{{ $pembayaran->links() }}</div>
                @endif
                <p class="erat-m3-rincian-catatan">
                    Presensi bertransport Rp0 (hangus) tetap tercatat, tetapi tidak membuat baris pembayaran dan tidak mengurangi kas.
                </p>
            </div>
        @endif
    </div>
@endsection
