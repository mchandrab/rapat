@extends('layouts.app')

@use('App\Support\Demo')

@section('title', $judul)
@section('pretitle', 'Rapat')

@section('content')
    @include('laporan.rinci.partials.kepala')

    @if ($rapat !== null)
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Presensi {{ $rapat->judul }}</h3>
                <div class="card-actions">
                    <form method="GET" action="{{ route('laporan.rinci', ['bagian' => $bagian]) }}" class="d-flex gap-2">
                        <input type="hidden" name="rapat" value="{{ $rapat->id }}">
                        <input type="hidden" name="cari" value="{{ $cari }}">
                        <select name="filter" class="form-select" onchange="this.form.submit()" aria-label="Filter presensi">
                            <option value="semua" @selected($filter === '' || $filter === 'semua')>Semua presensi</option>
                            <option value="sudah_pulang" @selected($filter === 'sudah_pulang')>Sudah pulang</option>
                            <option value="belum_pulang" @selected($filter === 'belum_pulang')>Belum pulang</option>
                            <option value="hangus" @selected($filter === 'hangus')>Transport Rp0 (hangus)</option>
                        </select>
                    </form>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter mb-0">
                    <thead>
                    <tr>
                        <th>NBA</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th class="text-nowrap">Jam Datang</th>
                        <th class="text-nowrap">Jam Pulang</th>
                        <th class="text-end">Potongan Tier</th>
                        <th class="text-end">Transport</th>
                        <th>Resi</th>
                        <th>Dicatat Oleh</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($baris as $row)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ \App\Support\Nba::format((string) $row->no_anggota) }}</td>
                            <td>{{ $row->nama }}</td>
                            <td><span class="badge bg-secondary-lt text-secondary">{{ ucfirst($row->kategori_anggota) }}</span></td>
                            <td class="text-nowrap">{{ $row->datang_at?->format('H:i:s') ?? '-' }}</td>
                            <td class="text-nowrap">{{ $row->pulang_at?->format('H:i:s') ?? '-' }}</td>
                            <td class="text-end">{{ (float) ($row->tier_potongan ?? 0) > 0 ? Demo::rupiah((float) $row->tier_potongan) : '-' }}</td>
                            <td class="text-end fw-bold {{ (float) $row->nominal_transport_final > 0 ? '' : 'text-danger' }}">
                                {{ (float) $row->nominal_transport_final > 0 ? Demo::rupiah((float) $row->nominal_transport_final) : 'Hangus (Rp0)' }}
                            </td>
                            <td class="text-nowrap">{{ $row->kode_resi ?? '-' }}</td>
                            <td>{{ $row->petugas ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-secondary py-4">Belum ada presensi tercatat.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($baris->hasPages())
                <div class="card-footer">{{ $baris->links() }}</div>
            @endif
        </div>
    @endif
@endsection
