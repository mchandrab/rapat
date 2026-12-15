@extends('layouts.app')

@use('App\Models\LogUndangan')

@php
    // BR-005: setiap aksi tetap tampil sebagai baris tersendiri, urutan terbaru dulu.
    $log = LogUndangan::query()
        ->with(['peserta.anggota', 'petugas'])
        ->orderByDesc('waktu_aksi')
        ->orderByDesc('id')
        ->paginate(25)
        ->withQueryString();
@endphp

@section('title', 'Riwayat Undangan')
@section('pretitle', 'Pelayanan')

@section('actions')
    <button class="btn btn-outline-primary" disabled title="Ekspor belum tersedia pada shell UI">
        <i class="ti ti-download me-1"></i>Ekspor
    </button>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Log kirim &amp; cetak undangan</h3>
            <span class="badge bg-secondary-lt ms-2">{{ $log->total() }} aksi</span>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead>
                <tr><th>Waktu</th><th>Anggota</th><th>Metode</th><th>Status</th><th>Petugas</th><th>Catatan</th><th>Undangan</th></tr>
                </thead>
                <tbody>
                @forelse ($log as $row)
                    <tr>
                        <td class="text-nowrap text-secondary">{{ $row->waktu_aksi->format('d/m/Y H:i') }}</td>
                        <td>
                            <div>{{ $row->peserta?->anggota?->nama ?? '—' }}</div>
                            <div class="text-secondary small">{{ $row->peserta?->anggota ? $row->peserta->anggota->nbaTampil() : '—' }}</div>
                        </td>
                        <td>
                            <span class="badge {{ $row->metode === LogUndangan::METODE_WA ? 'bg-green-lt text-green' : 'bg-azure-lt text-azure' }}">
                                <i class="ti ti-{{ $row->metode === LogUndangan::METODE_WA ? 'brand-whatsapp' : 'printer' }} me-1"></i>{{ $row->labelMetode() }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ match ($row->status) {
                                LogUndangan::DICETAK => 'bg-green-lt text-green',
                                LogUndangan::TERKIRIM => 'bg-green-lt text-green',
                                LogUndangan::DITERIMA_API => 'bg-azure-lt text-azure',
                                LogUndangan::GAGAL => 'bg-red-lt text-red',
                                default => 'bg-yellow-lt text-yellow',
                            } }}">{{ $row->labelStatus() }}</span>
                        </td>
                        <td>{{ $row->petugas?->name ?? 'Sistem' }}</td>
                        <td class="text-secondary small">{{ $row->detail_error ?? '—' }}</td>
                        <td class="text-end">
                            @if ($row->peserta?->status_verifikasi === \App\Models\Peserta::VERIFIED)
                                <a href="{{ route('undangan.cetak', $row->peserta) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-file-type-pdf me-1"></i>Simpan PDF
                                </a>
                            @else
                                <span class="text-secondary small">Belum Verified</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada undangan dikirim atau dicetak.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($log->hasPages())
            <div class="card-footer">{{ $log->links() }}</div>
        @endif
        <div class="card-footer text-secondary small">
            Status WhatsApp mengikuti bukti dari penyedia. Permintaan API yang diterima tidak otomatis berarti pesan sudah diterima anggota.
            Setiap kirim dan cetak ulang tampil sebagai baris tersendiri; QR rapat tetap sama.
        </div>
    </div>
@endsection
