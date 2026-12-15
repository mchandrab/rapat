@extends('layouts.app')

@use('App\Support\Demo')

@section('title', $judul)
@section('pretitle', 'Rapat')

@section('content')
    @include('laporan.rinci.partials.kepala')

    @if ($rapat !== null)
        @php($duaKali = $rapat->mode_presensi === '2x')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Presensi {{ $rapat->judul }}</h3>
                <div class="card-actions">
                    <form method="GET" action="{{ route('laporan.rinci', ['bagian' => $bagian]) }}" class="d-flex gap-2">
                        <input type="hidden" name="rapat" value="{{ $rapat->id }}">
                        <input type="hidden" name="cari" value="{{ $cari }}">
                        <select name="filter" class="form-select" onchange="this.form.submit()" aria-label="Filter presensi">
                            <option value="semua" @selected($filter === '' || $filter === 'semua')>Semua presensi</option>
                            @if ($duaKali)
                                <option value="sudah_pulang" @selected($filter === 'sudah_pulang')>Sudah pulang</option>
                                <option value="belum_pulang" @selected($filter === 'belum_pulang')>Belum pulang</option>
                            @endif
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
                        @if ($duaKali)
                            <th class="text-nowrap">Jam Pulang</th>
                        @endif
                        <th class="text-end">Potongan Tier</th>
                        <th class="text-end">Transport</th>
                        <th>Resi</th>
                        <th>Dicatat Oleh</th>
                        <th>Dibayar Oleh</th>
                        <th class="text-center">Tanda Tangan</th>
                        <th class="text-end">Foto</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($baris as $row)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ \App\Support\Nba::format((string) $row->no_anggota) }}</td>
                            <td>{{ $row->nama }}</td>
                            <td><span class="badge bg-secondary-lt text-secondary">{{ ucfirst($row->kategori_anggota) }}</span></td>
                            <td class="text-nowrap">{{ $row->datang_at?->format('H:i:s') ?? '-' }}</td>
                            @if ($duaKali)
                                <td class="text-nowrap">{{ $row->pulang_at?->format('H:i:s') ?? '-' }}</td>
                            @endif
                            <td class="text-end">{{ (float) ($row->tier_potongan ?? 0) > 0 ? Demo::rupiah((float) $row->tier_potongan) : '-' }}</td>
                            <td class="text-end fw-bold {{ $row->nominalTransport($rapat) === null ? 'text-danger' : '' }}">
                                {{ $row->labelTransport($rapat) }}
                            </td>
                            <td class="text-nowrap">{{ $row->kode_resi ?? '-' }}</td>
                            <td>{{ $row->petugas ?? '-' }}</td>
                            <td>{{ $row->pembayar ?? '-' }}</td>
                            <td class="text-center">
                                @if ($row->buktiAda('tte'))
                                    <a href="{{ route('presensi.bukti', [$row, 'tte']) }}" target="_blank" rel="noopener">
                                        <img src="{{ route('presensi.bukti', [$row, 'tte']) }}" alt="Tanda tangan {{ $row->nama }}"
                                             style="height: 40px" loading="lazy">
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($row->buktiAda('foto'))
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal" data-bs-target="#modalBuktiFoto"
                                            data-foto="{{ route('presensi.bukti', [$row, 'foto']) }}"
                                            data-nama="{{ $row->nama }}">Foto</button>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $duaKali ? 12 : 11 }}" class="text-center text-secondary py-4">Belum ada presensi tercatat.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($baris->hasPages())
                <div class="card-footer">{{ $baris->links() }}</div>
            @endif
        </div>

        <div class="modal fade" id="modalBuktiFoto" tabindex="-1" aria-hidden="true" aria-labelledby="modalBuktiFotoJudul">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalBuktiFotoJudul">Foto presensi</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body text-center">
                        <img id="modalBuktiFotoGambar" src="" alt="" class="img-fluid rounded">
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Satu modal dipakai ulang; alamat gambar baru diisi saat tombol ditekan.
            document.addEventListener('show.bs.modal', function (event) {
                if (event.target.id !== 'modalBuktiFoto') return;
                var tombol = event.relatedTarget;
                var nama = tombol.getAttribute('data-nama') || '';
                var gambar = document.getElementById('modalBuktiFotoGambar');
                gambar.src = tombol.getAttribute('data-foto');
                gambar.alt = 'Foto ' + nama;
                document.getElementById('modalBuktiFotoJudul').textContent = 'Foto ' + nama;
            });

            document.addEventListener('hidden.bs.modal', function (event) {
                if (event.target.id !== 'modalBuktiFoto') return;
                document.getElementById('modalBuktiFotoGambar').removeAttribute('src');
            });
        </script>
    @endif
@endsection
