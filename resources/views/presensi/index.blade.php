@extends('layouts.app')

@use('App\Models\Presensi')
@use('App\Models\Rapat')
@php
    $rapat = Rapat::query()->latest('id')->first();
    // rapat_id 0 tidak pernah ada, jadi rapat kosong menghasilkan halaman kosong tanpa cabang khusus.
    $presensi = Presensi::query()
        ->whereHas('peserta', fn ($q) => $q->where('rapat_id', $rapat?->id ?? 0))
        ->with(['peserta.anggota', 'pencatat'])
        ->orderByDesc('datang_at')
        ->orderByDesc('id')
        ->paginate(25)
        ->withQueryString();
@endphp

@section('title', 'Presensi & Bukti')
@section('pretitle', 'Kas & Transport')

@section('content')
    <div class="alert alert-info">
        <i class="ti ti-lock me-1"></i>
        Foto dan tanda tangan hanya dapat dibuka Admin dan Keuangan. Berkas disimpan di penyimpanan privat,
        tidak pernah menjadi tautan publik, dan tidak dihapus otomatis.
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Presensi {{ $rapat?->judul ?? '—' }}</h3>
            <div class="card-actions text-secondary small">{{ $presensi->total() }} peserta tercatat</div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter mb-0">
                <thead>
                <tr>
                    <th>Waktu datang</th>
                    <th>Waktu pulang</th>
                    <th>Nama anggota</th>
                    <th>NBA</th>
                    <th>Nominal</th>
                    <th>Dicatat oleh</th>
                    <th class="text-end">Bukti</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($presensi as $row)
                    @php($adaFoto = $row->buktiAda('foto'))
                    @php($adaTte = $row->buktiAda('tte'))
                    <tr>
                        <td class="text-secondary">{{ $row->datang_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="text-secondary">{{ $row->pulang_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="fw-bold">{{ $row->peserta?->anggota?->nama ?? '—' }}</td>
                        <td class="font-monospace">{{ $row->peserta?->anggota?->nbaTampil() ?? '—' }}</td>
                        <td>{{ $rapat === null ? '—' : $row->labelTransport($rapat) }}</td>
                        <td class="text-secondary">{{ $row->pencatat?->name ?? '—' }}</td>
                        <td class="text-end">
                            @if ($adaFoto)
                                <a href="{{ route('presensi.bukti', [$row, 'foto']) }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-primary">Foto</a>
                            @endif
                            @if ($adaTte)
                                <a href="{{ route('presensi.bukti', [$row, 'tte']) }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-primary">Tanda tangan</a>
                            @endif
                            @if (! $adaFoto && ! $adaTte)
                                <span class="text-secondary">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">
                            Belum ada presensi tercatat. Bukti muncul setelah Scanner memindai peserta.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($presensi->hasPages())
            <div class="card-footer">{{ $presensi->links() }}</div>
        @endif
    </div>
@endsection
