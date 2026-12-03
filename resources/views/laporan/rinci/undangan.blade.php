@extends('layouts.app')

@section('title', $judul)
@section('pretitle', 'Rapat')

@section('content')
    @include('laporan.rinci.partials.kepala')

    @if ($rapat !== null)
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Anggota diundang &mdash; {{ $rapat->judul }}</h3>
                <div class="card-actions">
                    <form method="GET" action="{{ route('laporan.rinci', ['bagian' => $bagian]) }}" class="d-flex gap-2">
                        <input type="hidden" name="rapat" value="{{ $rapat->id }}">
                        <input type="hidden" name="cari" value="{{ $cari }}">
                        <select name="filter" class="form-select" onchange="this.form.submit()" aria-label="Filter metode undangan">
                            <option value="semua" @selected($filter === '' || $filter === 'semua')>Semua metode</option>
                            <option value="wa" @selected($filter === 'wa')>WhatsApp</option>
                            <option value="cetak" @selected($filter === 'cetak')>Cetak</option>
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
                        <th>Status Verifikasi</th>
                        <th>Metode Terakhir</th>
                        <th>Status Terakhir</th>
                        <th class="text-nowrap">Aksi Terakhir</th>
                        <th>Petugas</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($baris as $row)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ \App\Support\Nba::format((string) $row->no_anggota) }}</td>
                            <td>{{ $row->nama }}</td>
                            <td>
                                <span class="badge {{ match ($row->status_verifikasi) {
                                    'verified' => 'bg-green-lt text-green',
                                    'rejected' => 'bg-red-lt text-red',
                                    default => 'bg-yellow-lt text-yellow',
                                } }}">{{ ucfirst($row->status_verifikasi) }}</span>
                            </td>
                            <td>{{ $row->metode === null ? '-' : ($row->metode === 'wa' ? 'WhatsApp' : 'Cetak') }}</td>
                            <td>
                                @if ($row->status_kirim === null)
                                    <span class="text-secondary">Belum dikirim</span>
                                @else
                                    <span class="badge {{ $row->status_kirim === 'gagal' ? 'bg-red-lt text-red' : 'bg-blue-lt text-blue' }}">
                                        {{ ucfirst(str_replace('_', ' ', $row->status_kirim)) }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $row->waktu_aksi ? \Illuminate\Support\Carbon::parse($row->waktu_aksi)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $row->petugas ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada undangan tercatat.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($baris->hasPages())
                <div class="card-footer">{{ $baris->links() }}</div>
            @endif
            <div class="card-footer text-secondary small">
                Satu baris per anggota dengan aksi undangan terakhirnya; anggota yang belum pernah diundang dan belum Verified tidak ditampilkan. Riwayat lengkap tiap kirim/cetak ada di menu <strong>Riwayat Undangan</strong>.
            </div>
        </div>
    @endif
@endsection
