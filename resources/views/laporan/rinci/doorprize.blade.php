@extends('layouts.app')

@section('title', $judul)
@section('pretitle', 'Rapat')

@section('content')
    @include('laporan.rinci.partials.kepala')

    @if ($rapat !== null)
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Hasil undian &mdash; {{ $rapat->judul }}</h3>
                <div class="card-actions">
                    <form method="GET" action="{{ route('laporan.rinci', ['bagian' => $bagian]) }}" class="d-flex gap-2">
                        <input type="hidden" name="rapat" value="{{ $rapat->id }}">
                        <input type="hidden" name="cari" value="{{ $cari }}">
                        <select name="filter" class="form-select" onchange="this.form.submit()" aria-label="Filter hasil undian">
                            <option value="semua" @selected($filter === '' || $filter === 'semua')>Semua hasil</option>
                            <option value="menang" @selected($filter === 'menang')>Menang</option>
                            <option value="gugur" @selected($filter === 'gugur')>Gugur</option>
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
                        <th>Hadiah</th>
                        <th>Hasil</th>
                        <th class="text-nowrap">Waktu</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($baris as $row)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ \App\Support\Nba::format((string) $row->no_anggota) }}</td>
                            <td>{{ $row->nama }}</td>
                            <td>{{ $row->nama_hadiah_snapshot ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $row->hasil === 'menang' ? 'bg-green-lt text-green' : 'bg-secondary-lt text-secondary' }}">
                                    {{ $row->hasil === 'menang' ? 'Menang' : 'Gugur' }}
                                </span>
                            </td>
                            <td class="text-nowrap">{{ $row->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada hasil undian pada rapat ini.</td></tr>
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
