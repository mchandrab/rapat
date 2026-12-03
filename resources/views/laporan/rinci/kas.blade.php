@extends('layouts.app')

@use('App\Support\Demo')

@section('title', $judul)
@section('pretitle', 'Rapat')

@section('content')
    @include('laporan.rinci.partials.kepala')

    @if ($rapat !== null)
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Ringkasan kas per Scanner</h3></div>
            <div class="table-responsive">
                <table class="table table-sm table-vcenter mb-0">
                    <thead>
                    <tr>
                        <th>Scanner</th>
                        <th class="text-end">Kas Awal</th>
                        <th class="text-end">Terbayar</th>
                        <th class="text-end">Sisa Seharusnya</th>
                        <th class="text-end">Sisa Fisik</th>
                        <th class="text-end">Selisih</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($ringkasKas as $row)
                        <tr>
                            <td>{{ $row['scanner'] }}</td>
                            <td class="text-end">{{ Demo::rupiah($row['kas_awal']) }}</td>
                            <td class="text-end">{{ Demo::rupiah($row['terbayar']) }}</td>
                            <td class="text-end">{{ Demo::rupiah($row['sisa']) }}</td>
                            <td class="text-end">{{ $row['sisa_fisik'] === null ? '-' : Demo::rupiah($row['sisa_fisik']) }}</td>
                            <td class="text-end {{ $row['selisih'] !== null && abs($row['selisih']) >= 0.005 ? 'text-danger fw-bold' : '' }}">
                                {{ $row['selisih'] === null ? '-' : Demo::rupiah($row['selisih']) }}
                            </td>
                            <td>{{ $row['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada kas Scanner pada rapat ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Pembayaran transport rinci</h3>
                <div class="card-actions text-secondary small">{{ $baris->total() }} pembayaran</div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter mb-0">
                    <thead>
                    <tr>
                        <th class="text-nowrap">Waktu</th>
                        <th>NBA</th>
                        <th>Nama</th>
                        <th class="text-end">Nominal</th>
                        <th>Scanner</th>
                        <th>Resi</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($baris as $row)
                        <tr>
                            <td class="text-nowrap">{{ $row->dibayar_pada?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="fw-semibold text-nowrap">{{ \App\Support\Nba::format((string) $row->no_anggota) }}</td>
                            <td>{{ $row->nama }}</td>
                            <td class="text-end fw-bold">{{ Demo::rupiah((float) $row->nominal) }}</td>
                            <td>{{ $row->scanner ?? '-' }}</td>
                            <td><a href="{{ route('resi.show', $row->kode_resi) }}" class="text-nowrap">{{ $row->kode_resi }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada pembayaran transport pada rapat ini.</td></tr>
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
