{{--
    Kepala halaman laporan rinci bersama: tab antar-bagian, pemilih rapat,
    kotak cari, dan tombol ekspor. Dipakai keempat halaman.
--}}
@php($labelRinci = ['presensi' => 'Presensi', 'undangan' => 'Anggota Diundang', 'kas' => 'Kas & Transport', 'doorprize' => 'Doorprize'])

@if (! empty($bagianRinci))
    <ul class="nav nav-pills erat-form-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link" href="{{ route('laporan.index', ['rapat' => $rapat?->id]) }}">Rekapitulasi</a>
        </li>
        @foreach ($bagianRinci as $rinci)
            <li class="nav-item">
                <a class="nav-link {{ $rinci === $bagian ? 'active' : '' }}" href="{{ route('laporan.rinci', ['bagian' => $rinci, 'rapat' => $rapat?->id]) }}">{{ $labelRinci[$rinci] }}</a>
            </li>
        @endforeach
    </ul>
@endif

<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label" for="rapat">Rapat</label>
                <select id="rapat" name="rapat" class="form-select" onchange="window.location='{{ route('laporan.rinci', ['bagian' => $bagian]) }}?rapat='+this.value">
                    @forelse ($daftarRapat as $pilihan)
                        <option value="{{ $pilihan->id }}" @selected($rapat?->id === $pilihan->id)>
                            {{ $pilihan->judul }} &mdash; {{ $pilihan->tgl_rapat->format('d/m/Y') }}
                            ({{ $pilihan->labelStatus() }})
                        </option>
                    @empty
                        <option value="">Belum ada rapat</option>
                    @endforelse
                </select>
            </div>
            <div class="col-md-4">
                <form method="GET" action="{{ route('laporan.rinci', ['bagian' => $bagian]) }}">
                    @if ($rapat !== null)
                        <input type="hidden" name="rapat" value="{{ $rapat->id }}">
                    @endif
                    <label class="form-label" for="cari">Cari anggota</label>
                    <input id="cari" name="cari" value="{{ $cari }}" class="form-control" placeholder="Nama atau NBA, mis. 339">
                </form>
            </div>
            <div class="col-md-2">
                @if ($rapat !== null)
                    <a href="{{ route('laporan.rinci.ekspor', ['bagian' => $bagian, 'rapat' => $rapat->id]) }}" class="btn btn-primary w-100">
                        <i class="ti ti-download me-1"></i>Ekspor XLSX
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($rapat === null)
    <div class="alert alert-warning mb-0">
        <i class="ti ti-info-circle me-1"></i>Belum ada rapat. Laporan dibuat setelah Admin menyiapkan rapat.
    </div>
@endif
