<?php

use App\Models\KasScanner;
use App\Models\Peserta;
use App\Models\Presensi;
use App\Models\Rapat;
use App\Services\PresensiScan;
use App\Support\Demo;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $token = '';

    public $foto = null;

    public string $tandaTangan = '';

    public string $pesan = '';

    public bool $berhasil = false;

    public ?string $resiTerakhir = null;

    public float $nominalTerakhir = 0;

    /** @var array<string, mixed>|null */
    public ?array $pesertaDitemukan = null;

    public string $tahap = 'scan';

    /** D-034: hanya dipakai pada Mode Presensi 2x. */
    public string $mode = 'datang';

    public function updatedMode(): void
    {
        $this->siapkanScanBerikutnya();
    }

    public function periksaToken(): void
    {
        abort_unless(auth()->user()->role === 'scanner', 403);

        // Abaikan QR yang terbaca saat tahap lain agar alur wizard tidak melompat mundur.
        if ($this->tahap !== 'scan') {
            return;
        }

        $this->validate(['token' => ['required', 'string', 'max:255']]);

        $rapat = Rapat::query()->latest('id')->first();

        if ($rapat === null || ! $rapat->presensiDibuka()) {
            $this->gagalPeriksa('Presensi belum dibuka Admin atau rapat sudah ditutup.');

            return;
        }

        $peserta = (new PresensiScan)->peserta($rapat, $this->token);

        if ($peserta === null) {
            $this->gagalPeriksa('QR atau Nomor Buku Anggota tidak dikenali untuk rapat ini.');

            return;
        }

        if ($peserta->status_verifikasi !== Peserta::VERIFIED) {
            $this->gagalPeriksa('Peserta belum Verified; presensi ditolak.');

            return;
        }

        if ($peserta->anggota === null || $peserta->anggota->status_anggota !== 'aktif') {
            $this->gagalPeriksa('Anggota sudah Nonaktif; presensi ditolak.');

            return;
        }

        $presensi = Presensi::query()->where('peserta_id', $peserta->id)->first();
        $pulang = $rapat->mode_presensi === '2x' && $this->mode === 'pulang';

        if ($pulang && $presensi === null) {
            $this->gagalPeriksa('Peserta belum tercatat datang; catat kedatangan lebih dulu.');

            return;
        }

        if ($pulang && $presensi?->pulang_at !== null) {
            $this->gagalPeriksa('Peserta ini sudah tercatat pulang.');

            return;
        }

        if (! $pulang && $presensi !== null) {
            $this->gagalPeriksa($rapat->mode_presensi === '2x'
                ? 'Peserta sudah tercatat datang. Gunakan tab Pulang untuk mencatat kepulangan.'
                : 'Peserta ini sudah tercatat presensi.');

            return;
        }

        $anggota = $peserta->anggota;
        $this->pesertaDitemukan = [
            'id' => $peserta->id,
            'nama' => $anggota->nama,
            'nba' => $anggota->nbaTampil(),
            'jenis' => $anggota->labelJenis(),
            'status_anggota' => 'Aktif',
            'status_verifikasi' => 'Verified',
            'rapat' => $rapat->judul,
        ];
        $this->pesan = '';
        $this->berhasil = false;
        $this->tahap = 'verifikasi';
        $this->dispatch('peserta-ditemukan');
    }

    /** Petugas memilih satu nama dari daftar hasil pencarian digit terakhir NBA. */
    public function pilihNba(string $nba): void
    {
        $this->token = $nba;
        $this->periksaToken();
    }

    public function lanjutKeBukti(): void
    {
        if ($this->pesertaDitemukan === null || $this->token === '') {
            $this->gagalPeriksa('Pindai QR atau isi Nomor Buku Anggota lebih dulu.');

            return;
        }

        $this->tahap = 'bukti';
        $this->dispatch('bukti-dimulai');
    }

    public function batalVerifikasi(): void
    {
        $this->siapkanScanBerikutnya();
    }

    public function scanBerikutnya(): void
    {
        $this->siapkanScanBerikutnya();
    }

    private function aturanDatang(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
            'foto' => ['required', 'image', 'max:5120'],
            'tandaTangan' => ['required', 'string'],
        ];
    }

    private function aturanPulang(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'token.required' => 'Isi Nomor Buku Anggota peserta lebih dulu.',
            'foto.required' => 'Foto peserta wajib diambil dari kamera.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.max' => 'Foto maksimal 5 MB.',
            'tandaTangan.required' => 'Tanda tangan peserta wajib digambar di layar.',
        ];
    }

    public function scan(): void
    {
        abort_unless(auth()->user()->role === 'scanner', 403);

        if ($this->tahap !== 'bukti' || $this->pesertaDitemukan === null) {
            $this->gagalPeriksa('Pindai dan verifikasi data peserta lebih dulu.');

            return;
        }

        $rapat = Rapat::query()->latest('id')->first();

        if ($rapat === null) {
            $this->pesan = 'Belum ada rapat yang disiapkan Admin.';
            $this->berhasil = false;

            return;
        }

        $pulang = $rapat->mode_presensi === '2x' && $this->mode === 'pulang';

        $this->validate($pulang ? $this->aturanPulang() : $this->aturanDatang());

        if (! $pulang && ! str_starts_with($this->tandaTangan, 'data:image/png;base64,')) {
            $this->addError('tandaTangan', 'Tanda tangan belum digambar.');

            return;
        }

        $hasil = $pulang
            ? (new PresensiScan)->pulang($rapat, trim($this->token), auth()->user())
            : (new PresensiScan)->catat($rapat, trim($this->token), auth()->user(), $this->foto, $this->tandaTangan);

        $this->pesan = $hasil['pesan'];
        $this->berhasil = $hasil['ok'];
        $this->resiTerakhir = $hasil['presensi']?->kode_resi;
        $this->nominalTerakhir = (float) $hasil['nominal'];

        if ($hasil['ok']) {
            $this->reset('foto', 'tandaTangan');
            $this->tahap = 'resi';
            $this->dispatch('presensi-dicatat');
        } else {
            $this->tahap = 'scan';
            $this->pesertaDitemukan = null;
            $this->reset('foto', 'tandaTangan', 'token');
            $this->dispatch('scanner-siap');
        }
    }

    private function gagalPeriksa(string $pesan): void
    {
        $this->pesan = $pesan;
        $this->berhasil = false;
        $this->pesertaDitemukan = null;
        $this->tahap = 'scan';
        $this->reset('foto', 'tandaTangan', 'token');
        $this->dispatch('scanner-siap');
    }

    private function siapkanScanBerikutnya(): void
    {
        $this->reset('foto', 'tandaTangan', 'token', 'pesan', 'resiTerakhir', 'nominalTerakhir', 'pesertaDitemukan');
        $this->berhasil = false;
        $this->tahap = 'scan';
        $this->resetValidation();
        $this->dispatch('scanner-siap');
    }

    public function with(): array
    {
        $rapat = Rapat::query()->latest('id')->first();
        $kas = $rapat === null ? null : $rapat->kas()->where('scanner_user_id', auth()->id())->first();
        $tampil = $this->tahap === 'scan';

        return [
            'rapat' => $rapat,
            'kas' => $kas,
            // Kas dan saldo hanya tampil di layar pindai; tahap lain tidak perlu query ini.
            'sisaKas' => $tampil && $kas !== null ? $kas->sisa() : 0.0,
            'cari' => $rapat === null || ! $tampil
                ? ['peserta' => collect(), 'total' => 0]
                : (new PresensiScan)->cariNba($rapat, $this->token),
            // View hanya menampilkan lima pembayaran terakhir; sisanya tidak perlu dihidrasi.
            'pembayaran' => ! $tampil || $kas === null
                ? collect()
                : $kas->pembayaran()->with('peserta.anggota')->latest('id')->limit(5)->get(),
        ];
    }
};
?>

<div class="erat-flow mx-auto">
    <div id="statusKoneksi" class="alert alert-danger d-none" role="status" wire:ignore>
        <i class="ti ti-wifi-off me-1"></i><b>Koneksi terputus.</b> Pemindaian dan pembayaran dihentikan.
    </div>

    @if ($tahap === 'scan')
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3 px-1">
            <div>
                <div class="text-secondary small">Kas tersedia</div>
                <div class="h2 mb-0">{{ Demo::rupiah($sisaKas) }}</div>
            </div>
            <div class="text-end">
                <span class="badge {{ $kas?->status === KasScanner::AKTIF ? 'bg-green-lt text-green' : 'bg-yellow-lt text-yellow' }}">{{ $kas?->labelStatus() ?? 'Belum dialokasikan' }}</span>
                <div class="text-secondary small mt-1">{{ $rapat?->judul ?? 'Belum ada rapat' }}</div>
            </div>
        </div>

        @if ($kas?->status === KasScanner::MENUNGGU)
            <div class="alert alert-warning">
                <i class="ti ti-cash me-1"></i>Uang kas sudah diserahkan Keuangan. Hitung dan pastikan nominalnya, lalu konfirmasi.
                <form method="POST" action="{{ route('kas.terima') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="btn btn-warning w-100">Saya sudah menerima kas {{ Demo::rupiah((float) $kas->kas_awal) }}</button>
                </form>
            </div>
        @elseif ($kas === null)
            <div class="alert alert-secondary">Kas awal belum dialokasikan Keuangan.</div>
        @elseif ($rapat !== null && $kas->status === KasScanner::AKTIF && $sisaKas < $rapat->batasPeringatan())
            <div class="alert alert-warning"><i class="ti ti-alert-triangle me-1"></i>Kas menipis: sisa {{ Demo::rupiah($sisaKas) }}.</div>
        @endif
    @endif

    @if ($rapat === null || ! $rapat->presensiDibuka())
        <div class="card"><div class="card-body"><div class="alert alert-warning mb-0"><i class="ti ti-lock me-1"></i>Presensi belum dibuka Admin atau rapat sudah ditutup.</div></div></div>
    @else
        @php
            // Kamera hanya tampil di layar scan; tahap foto memakai pratinjau sendiri.
            $tampilKamera = $tahap === 'scan';
        @endphp

        @if ($rapat->mode_presensi === '2x')
            <div class="erat-mode-switch mb-3" role="group" aria-label="Jenis pemindaian">
                <button type="button" class="btn {{ $mode === 'datang' ? 'btn-primary' : 'btn-ghost-secondary' }}" wire:click="$set('mode', 'datang')">1. Datang</button>
                <button type="button" class="btn {{ $mode === 'pulang' ? 'btn-primary' : 'btn-ghost-secondary' }}" wire:click="$set('mode', 'pulang')">2. Pulang &amp; Bayar</button>
            </div>
        @endif

        @if ($pesan !== '' && ! $berhasil)
            <div class="alert alert-danger" role="alert"><i class="ti ti-alert-circle me-1"></i>{{ $pesan }}</div>
        @endif

        {{-- Kartu kamera tidak pernah dilepas dari DOM agar aliran kamera bertahan antar tahap. --}}
        <div class="card erat-camera-card border-0 {{ $tampilKamera ? '' : 'd-none' }}">
            <div class="erat-camera-stage">
                <div class="erat-viewfinder">
                    <div id="qrReader" class="erat-qr-reader overflow-hidden" wire:ignore></div>
                </div>
            </div>
            <div class="erat-camera-actions">
                <div class="d-flex gap-2">
                    <button type="button" id="kameraMulai" class="btn btn-primary flex-fill"><i class="ti ti-camera me-1"></i>Nyalakan kamera</button>
                    <button type="button" id="kameraStop" class="btn btn-outline-secondary d-none" aria-label="Matikan kamera"><i class="ti ti-camera-off"></i></button>
                </div>
                <div id="kameraStatus" class="text-secondary small text-center mt-2" role="status"></div>
                <div class="mt-3">
                    <label class="form-label" for="nbaPresensi">Nomor Buku Anggota</label>
                    <div class="input-group">
                        <input id="nbaPresensi" wire:model.live.debounce.350ms="token" inputmode="numeric" class="form-control @error('token') is-invalid @enderror" autocomplete="off" placeholder="Ketik digit terakhir, mis. 004">
                        <button type="button" class="btn btn-primary" wire:click="periksaToken" wire:loading.attr="disabled" wire:target="periksaToken">Periksa</button>
                    </div>
                    <div class="form-hint">Cukup beberapa digit terakhir NBA; daftar peserta Verified muncul di bawah lalu pilih satu.</div>
                    @error('token')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                    @if ($cari['peserta']->isNotEmpty())
                        <div class="erat-nba-daftar mt-2" role="list" aria-label="Hasil pencarian Nomor Buku Anggota">
                            @foreach ($cari['peserta'] as $calon)
                                <button type="button" class="erat-nba-item" role="listitem" wire:key="nba-{{ $calon->id }}" wire:click="pilihNba('{{ $calon->anggota?->no_anggota }}')">
                                    <span class="erat-nba-teks">
                                        <span class="erat-nba-nama">{{ $calon->anggota?->nama ?? '—' }}</span>
                                        <span class="erat-nba-sub">{{ $calon->anggota?->nbaTampil() }} · {{ $calon->anggota?->labelJenis() }}</span>
                                    </span>
                                    @if ($calon->presensi)
                                        <span class="erat-nba-status">{{ $calon->presensi->pulang_at === null ? 'Sudah datang' : 'Sudah pulang' }}</span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                        @if ($cari['total'] > $cari['peserta']->count())
                            <div class="form-hint">
                                Menampilkan {{ $cari['peserta']->count() }} dari {{ $cari['total'] }} anggota. Ketik digit yang lebih spesifik.
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        @if ($tahap === 'verifikasi' && $pesertaDitemukan)
            <div class="erat-sheet" role="dialog" aria-modal="true" aria-labelledby="judulVerifikasi">
                <div class="erat-sheet-backdrop" wire:click="batalVerifikasi"></div>
                <div class="erat-sheet-panel">
                    <span class="erat-sheet-handle" aria-hidden="true"></span>

                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="erat-sheet-icon"><i class="ti ti-user-check"></i></span>
                        <div>
                            <div class="small text-uppercase text-primary fw-bold">Verifikasi Petugas</div>
                            <h2 class="h3 mb-0" id="judulVerifikasi">Verifikasi data anggota</h2>
                        </div>
                    </div>

                    <div class="erat-sheet-list">
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><span class="text-secondary">Nama anggota</span><b class="text-end">{{ $pesertaDitemukan['nama'] }}</b></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><span class="text-secondary">Nomor Buku Anggota</span><span class="font-monospace fw-bold text-end">{{ $pesertaDitemukan['nba'] }}</span></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><span class="text-secondary">Jenis anggota</span><b class="text-end">{{ $pesertaDitemukan['jenis'] }}</b></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><span class="text-secondary">Status anggota</span><span class="badge bg-green-lt text-green">{{ $pesertaDitemukan['status_anggota'] }}</span></div>
                        <div class="d-flex justify-content-between gap-2 py-2 border-bottom"><span class="text-secondary">Status verifikasi</span><span class="badge bg-green-lt text-green">{{ $pesertaDitemukan['status_verifikasi'] }}</span></div>
                        <div class="d-flex justify-content-between gap-2 pt-2"><span class="text-secondary">Rapat</span><span class="text-end">{{ $pesertaDitemukan['rapat'] }}</span></div>
                    </div>

                    <div class="d-grid gap-2 mt-3">
                        <button type="button" class="btn btn-primary btn-lg" wire:click="lanjutKeBukti">Verifikasi &amp; Lanjut <i class="ti ti-arrow-right ms-1"></i></button>
                        <button type="button" class="btn btn-link" wire:click="batalVerifikasi">Data tidak sesuai</button>
                    </div>
                </div>
            </div>
        @endif

        @if ($tahap === 'bukti')
            <div class="erat-flow-screen">
                <div class="erat-flow-bar">
                    <button type="button" class="btn btn-icon btn-ghost-secondary" wire:click="batalVerifikasi" aria-label="Kembali ke pemindaian"><i class="ti ti-arrow-left"></i></button>
                    <div>
                        <div class="small text-uppercase text-primary fw-bold">Langkah 3</div>
                        <h2 class="h3 mb-0">Foto &amp; tanda tangan</h2>
                    </div>
                </div>

                {{-- Tanpa wire:submit: satu-satunya jalur simpan adalah tombol #tombolPresensi yang mengirim tanda tangan lebih dulu. --}}
                <form id="formPresensi">
                    @if ($rapat->mode_presensi === '2x' && $mode === 'pulang')
                        <div class="alert alert-info mb-0"><i class="ti ti-cash me-1"></i>Konfirmasi kepulangan dan pembayaran. Foto serta tanda tangan sudah diambil saat datang.</div>
                    @else
                        <div class="erat-photo-box" wire:ignore>
                            <video id="fotoPreview" class="erat-photo-preview" autoplay muted playsinline></video>
                            <img id="fotoHasil" class="erat-photo-hasil d-none" alt="Pratinjau foto peserta">
                            <span id="fotoPetunjuk" class="erat-photo-hint"><i class="ti ti-camera-plus me-1" aria-hidden="true"></i>Arahkan kamera ke wajah peserta</span>
                        </div>
                        <button type="button" id="fotoNyalakanKamera" class="btn btn-outline-primary w-100 mt-2 d-none"><i class="ti ti-camera me-1"></i>Nyalakan kamera</button>
                        <button type="button" id="ambilFoto" class="btn btn-primary w-100 mt-2"><i class="ti ti-camera me-1"></i>Ambil foto dari kamera aktif</button>
                        <button type="button" id="ulangiFoto" class="btn btn-outline-primary w-100 mt-2 d-none"><i class="ti ti-refresh me-1"></i>Ambil ulang foto</button>
                        <button type="button" id="batalUnggah" class="btn btn-outline-secondary w-100 mt-2 d-none"><i class="ti ti-x me-1"></i>Batalkan unggahan</button>
                        <button type="button" id="unggahUlang" class="btn btn-warning w-100 mt-2 d-none"><i class="ti ti-upload me-1"></i>Unggah ulang foto ini</button>
                        <div id="fotoKameraStatus" class="text-secondary small text-center mt-2" role="status"></div>
                        <div class="form-hint">Foto wajib diambil langsung dari kamera; izin kamera cukup diberikan sekali.</div>
                        @error('foto')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                        <div class="erat-tte-box mt-3">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <h3 class="h4 mb-0">Tanda tangan peserta</h3>
                                <button type="button" id="tteHapus" class="btn btn-sm btn-ghost-danger">Hapus TTD</button>
                            </div>
                            {{-- Tanda tangan hanya hidup di canvas sampai Simpan ditekan, jadi render ulang tidak boleh menyentuhnya. --}}
                            <canvas id="tteCanvas" width="600" height="220" class="form-control erat-tte-canvas @error('tandaTangan') is-invalid @enderror" aria-label="Area tanda tangan" wire:ignore></canvas>
                            @error('tandaTangan')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>
                    @endif

                    <div class="d-grid gap-2 mt-3">
                        <button type="button" id="tombolPresensi" class="btn btn-primary btn-lg">
                            <span id="tombolPresensiLabel"><i class="ti ti-check me-1"></i>{{ $mode === 'pulang' ? 'Konfirmasi Pulang & Bayar' : 'Simpan Presensi' }}</span>
                            <span id="tombolPresensiSibuk" class="d-none"><span class="spinner-border spinner-border-sm me-1"></span>Memproses...</span>
                        </button>
                        <button type="button" class="btn btn-link" wire:click="batalVerifikasi">Batal</button>
                    </div>
                </form>
            </div>
        @endif

        @if ($tahap === 'resi')
            <div class="erat-flow-screen text-center">
                <div class="erat-success-icon"><i class="ti ti-check" aria-hidden="true"></i></div>
                <h2 class="h2 mt-3 mb-1">Presensi berhasil</h2>
                <p class="text-secondary">{{ $pesan }}</p>

                <div class="erat-ticket text-start">
                    <div class="text-center">
                        <div class="small text-uppercase text-secondary">Resi kehadiran eRAT</div>
                        <div class="fw-bold">Koperasi Kredit Rukun</div>
                    </div>
                    <div class="erat-ticket-cut" aria-hidden="true"></div>
                    <div class="d-flex justify-content-between gap-2 py-1"><span class="text-secondary">Anggota</span><b class="text-end">{{ $pesertaDitemukan['nama'] ?? '—' }}</b></div>
                    <div class="d-flex justify-content-between gap-2 py-1"><span class="text-secondary">NBA</span><span class="font-monospace">{{ $pesertaDitemukan['nba'] ?? '—' }}</span></div>
                    <div class="d-flex justify-content-between gap-2 py-1"><span class="text-secondary">Transport</span><b>{{ Demo::rupiah($nominalTerakhir) }}</b></div>
                    <div class="d-flex justify-content-between gap-2 py-1"><span class="text-secondary">Kode resi</span><span class="font-monospace">{{ $resiTerakhir ?? 'Tidak ada (Rp0)' }}</span></div>
                </div>

                <div class="d-grid gap-2 mt-3">
                    @if ($resiTerakhir)<a href="{{ route('resi.show', $resiTerakhir) }}" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="ti ti-receipt me-1"></i>Buka / Cetak Resi</a>@endif
                    <button type="button" class="btn btn-primary btn-lg" wire:click="scanBerikutnya">Scan peserta berikutnya</button>
                </div>
            </div>
        @endif
    @endif

    @if ($tahap === 'scan')
        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title">Pembayaran terakhir</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($pembayaran as $bayar)
                    <div class="list-group-item" wire:key="bayar-{{ $bayar->id }}">
                        <div class="row align-items-center g-2"><div class="col"><div class="fw-semibold">{{ $bayar->peserta?->anggota?->nama ?? '—' }}</div><div class="text-secondary small">{{ $bayar->peserta?->anggota?->nbaTampil() ?? '—' }} · {{ $bayar->dibayar_pada?->format('H:i') }}</div></div><div class="col-auto text-end"><div class="fw-bold">{{ Demo::rupiah((float) $bayar->nominal) }}</div><a href="{{ route('resi.show', $bayar->kode_resi) }}" target="_blank" rel="noopener" class="small">Resi</a></div></div>
                    </div>
                @empty
                    <div class="list-group-item text-center text-secondary py-4">Belum ada pembayaran.</div>
                @endforelse
            </div>
        </div>
    @endif
</div>

@assets
<script src="{{ asset('vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
@endassets

@script
<script>
    // Canvas tanda tangan baru ada saat tahap bukti dirender, jadi disiapkan saat itu.
    const siapkanTte = () => {
        const canvas = document.getElementById('tteCanvas');
        if (! canvas || canvas.dataset.siap) {
            return;
        }

        canvas.dataset.siap = '1';

        const ctx = canvas.getContext('2d');
        const hapus = document.getElementById('tteHapus');
        let menggambar = false;
        let adaGoresan = false;

        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#111';

        const posisi = (event) => {
            const kotak = canvas.getBoundingClientRect();

            return {
                x: (event.clientX - kotak.left) * (canvas.width / kotak.width),
                y: (event.clientY - kotak.top) * (canvas.height / kotak.height),
            };
        };

        canvas.addEventListener('pointerdown', (event) => {
            menggambar = true;
            adaGoresan = true;
            canvas.setPointerCapture(event.pointerId);
            const titik = posisi(event);
            ctx.beginPath();
            ctx.moveTo(titik.x, titik.y);
        });

        canvas.addEventListener('pointermove', (event) => {
            if (! menggambar) {
                return;
            }

            const titik = posisi(event);
            ctx.lineTo(titik.x, titik.y);
            ctx.stroke();
        });

        const selesai = () => {
            if (! menggambar) {
                return;
            }

            // Tanda tangan baru dikirim saat Simpan ditekan; menggambar tidak memicu request.
            menggambar = false;
        };

        canvas.addEventListener('pointerup', selesai);
        canvas.addEventListener('pointerleave', selesai);

        hapus?.addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            adaGoresan = false;
        });

        // Dipanggil tombol Simpan: kirim PNG sekali bersama aksi scan.
        window.eratAmbilTte = () => {
            const png = adaGoresan ? canvas.toDataURL('image/png') : '';
            $wire.set('tandaTangan', png, false);

            return $wire.scan();
        };

        $wire.on('presensi-dicatat', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            adaGoresan = false;
        });
    };

    const kotakQr = document.getElementById('qrReader');
    if (kotakQr && ! kotakQr.dataset.siap) {
        kotakQr.dataset.siap = '1';

        const mulaiBtn = document.getElementById('kameraMulai');
        const stopBtn = document.getElementById('kameraStop');
        const status = document.getElementById('kameraStatus');
        const pemindai = new Html5Qrcode('qrReader');
        let aktif = false;
        let dipause = false;
        let memproses = false;

        const tulis = (teks) => {
            if (status) {
                status.textContent = teks;
            }

            const statusFoto = document.getElementById('fotoKameraStatus');

            if (statusFoto) {
                statusFoto.textContent = teks;
            }
        };

        // Tahap foto memakai <video> kedua yang berbagi aliran kamera yang sama.
        const pratinjauFoto = () => document.getElementById('fotoPreview');

        const salinPratinjau = () => {
            const sumber = kotakQr.querySelector('video');
            const target = pratinjauFoto();

            if (target && sumber?.srcObject && target.srcObject !== sumber.srcObject) {
                target.srcObject = sumber.srcObject;
                target.play().catch(() => {});
            }
        };

        const sinkronTombolFoto = () => {
            document.getElementById('fotoNyalakanKamera')?.classList.toggle('d-none', aktif);
        };

        const henti = () => {
            if (! aktif) {
                return;
            }

            aktif = false;
            dipause = false;
            memproses = false;
            mulaiBtn?.classList.remove('d-none');
            stopBtn?.classList.add('d-none');
            sinkronTombolFoto();

            pemindai.stop().then(() => pemindai.clear()).catch(() => {});
        };

        const mulai = async () => {
            if (aktif) {
                return;
            }

            tulis('Menyiapkan kamera...');

            try {
                await pemindai.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: 250 },
                    async (teks) => {
                        if (memproses) {
                            return;
                        }

                        memproses = true;
                        dipause = true;
                        pemindai.pause(false);
                        tulis('QR terbaca. Memeriksa data anggota...');
                        await $wire.set('token', teks);
                        await $wire.periksaToken();
                    },
                    () => {},
                );

                aktif = true;
                dipause = false;
                mulaiBtn?.classList.add('d-none');
                stopBtn?.classList.remove('d-none');
                tulis('Arahkan kamera ke QR undangan peserta.');
                salinPratinjau();
                sinkronTombolFoto();
            } catch (galat) {
                tulis('Kamera tidak dapat dinyalakan. Isi Nomor Buku Anggota atau periksa izin kamera.');
            }
        };

        mulaiBtn?.addEventListener('click', mulai);
        stopBtn?.addEventListener('click', henti);
        document.addEventListener('livewire:navigating', henti);

        const lanjutkanKamera = () => {
            memproses = false;

            if (aktif && dipause) {
                try {
                    pemindai.resume();
                    dipause = false;
                    tulis('Arahkan kamera ke QR undangan peserta.');
                } catch (galat) {}
            }
        };

        $wire.on('peserta-ditemukan', () => {
            if (aktif && ! dipause) {
                pemindai.pause(false);
                dipause = true;
            }
            memproses = true;
            tulis('QR valid. Cocokkan data anggota.');

            // Setelah nama diketuk, kolom menampilkan NBA penuh agar ketikan
            // setengah jadi tidak menimpa pilihan saat debounce menyusul.
            const isiNba = document.getElementById('nbaPresensi');
            if (isiNba && $wire.get('token')) {
                isiNba.value = $wire.get('token');
            }
        });
        $wire.on('bukti-dimulai', () => {
            siapkanTte();
            salinPratinjau();
            sinkronTombolFoto();
            tulis(aktif ? 'Kamera tetap aktif. Posisikan wajah lalu ambil foto.' : 'Nyalakan kamera untuk memotret peserta.');
        });
        $wire.on('scanner-siap', lanjutkanKamera);

        // Hasil foto tampil dari blob di HP, tanpa unduhan ulang dari server.
        const kotakFoto = document.querySelector('.erat-photo-box');
        const imgHasil = () => document.getElementById('fotoHasil');
        const petunjukFoto = () => document.getElementById('fotoPetunjuk');
        let objekFoto = null;
        let fotoSiap = null;
        let sedangUnggah = false;

        const bersihkanObjek = () => {
            if (objekFoto) {
                URL.revokeObjectURL(objekFoto);
                objekFoto = null;
            }
        };

        // Tombol simpan tidak boleh dipakai selama unggahan berjalan.
        const kunciSimpan = (kunci) => {
            const tombol = document.getElementById('tombolPresensi');
            const label = document.getElementById('tombolPresensiLabel');
            const sibuk = document.getElementById('tombolPresensiSibuk');

            if (tombol) {
                tombol.disabled = kunci;
            }

            label?.classList.toggle('d-none', kunci);
            sibuk?.classList.toggle('d-none', ! kunci);
        };

        const tampilkanHasil = () => {
            imgHasil()?.classList.toggle('d-none', ! objekFoto);
            petunjukFoto()?.classList.toggle('d-none', !! objekFoto);
        };

        // Peserta berganti: buang pratinjau lama supaya tidak tertukar dengan peserta berikutnya.
        window.addEventListener('erat-foto-bersih', () => {
            bersihkanObjek();
            fotoSiap = null;
            const gambar = imgHasil();

            if (gambar) {
                gambar.removeAttribute('src');
            }

            aturFoto('siap');
        });

        // siap = kamera hidup tanpa foto; unggah = foto terlihat, kirim berjalan;
        // tersimpan = server sudah menerima; gagal = pratinjau tetap, bisa diunggah ulang.
        const aturFoto = (status) => {
            sedangUnggah = status === 'unggah';

            document.getElementById('ambilFoto')?.classList.toggle('d-none', status !== 'siap');
            document.getElementById('ulangiFoto')?.classList.toggle('d-none', status !== 'tersimpan');
            document.getElementById('batalUnggah')?.classList.toggle('d-none', status !== 'unggah');
            document.getElementById('unggahUlang')?.classList.toggle('d-none', status !== 'gagal');
            tampilkanHasil();
            kunciSimpan(status === 'unggah' || status === 'gagal');
        };

        const unggahFoto = () => {
            if (! fotoSiap || sedangUnggah) {
                return;
            }

            aturFoto('unggah');
            tulis('Mengunggah foto... 0%');

            $wire.upload(
                'foto',
                fotoSiap,
                () => {
                    aturFoto('tersimpan');
                    tulis('Foto peserta tersimpan di server.');
                    salinPratinjau();
                },
                () => {
                    aturFoto('gagal');
                    tulis('Foto gagal diunggah. Periksa koneksi lalu tekan Unggah ulang.');
                },
                (event) => tulis(`Mengunggah foto... ${event.detail.progress}%`),
                () => {
                    // Dibatalkan petugas: foto tetap ada, server belum menerimanya.
                    aturFoto('gagal');
                    tulis('Unggahan dibatalkan. Foto masih tersimpan di HP.');
                },
            );
        };

        // Dipanggil tombol Simpan: tanda tangan dikirim sekali bersama aksi scan.
        document.addEventListener('click', (event) => {
            if (event.target.closest('#batalUnggah')) {
                $wire.cancelUpload('foto');
                return;
            }

            if (event.target.closest('#unggahUlang')) {
                unggahFoto();
                return;
            }

            if (event.target.closest('#ulangiFoto')) {
                bersihkanObjek();
                fotoSiap = null;
                aturFoto('siap');
                tulis('Posisikan wajah lalu ambil foto.');
                return;
            }

            if (event.target.closest('#fotoNyalakanKamera')) {
                mulaiBtn?.click();
                return;
            }

            if (! event.target.closest('#ambilFoto')) {
                return;
            }
            const target = pratinjauFoto();
            const video = target && target.videoWidth > 0 ? target : kotakQr.querySelector('video');

            if (! video || video.videoWidth === 0) {
                tulis('Kamera belum siap. Nyalakan kamera lalu ambil foto.');
                return;
            }

            // Hasil foto = bagian yang tampak di bingkai pratinjau (object-fit: cover), bukan seluruh sensor.
            const bingkai = kotakFoto;
            const rasio = bingkai && bingkai.clientHeight > 0
                ? bingkai.clientWidth / bingkai.clientHeight
                : video.videoWidth / video.videoHeight;
            let sumberW = video.videoWidth;
            let sumberH = video.videoHeight;
            let sumberX = 0;
            let sumberY = 0;

            if (sumberW / sumberH > rasio) {
                sumberW = Math.round(sumberH * rasio);
                sumberX = Math.round((video.videoWidth - sumberW) / 2);
            } else {
                sumberH = Math.round(sumberW / rasio);
                sumberY = Math.round((video.videoHeight - sumberH) / 2);
            }

            // Foto cukup 960 px sisi terpanjang: unggahan cepat, wajah tetap jelas saat diperiksa.
            const skala = Math.min(1, 960 / Math.max(sumberW, sumberH));
            const fotoCanvas = document.createElement('canvas');
            fotoCanvas.width = Math.round(sumberW * skala);
            fotoCanvas.height = Math.round(sumberH * skala);
            fotoCanvas.getContext('2d')
                .drawImage(video, sumberX, sumberY, sumberW, sumberH, 0, 0, fotoCanvas.width, fotoCanvas.height);
            tulis('Menyiapkan foto peserta...');

            fotoCanvas.toBlob((blob) => {
                if (! blob) {
                    tulis('Foto gagal diambil. Silakan ulangi.');
                    return;
                }

                // Pratinjau langsung dari memori HP, bukan unduhan dari server.
                bersihkanObjek();
                objekFoto = URL.createObjectURL(blob);
                fotoSiap = new File([blob], `foto-peserta-${Date.now()}.jpg`, { type: 'image/jpeg' });

                const gambar = imgHasil();
                if (gambar) {
                    gambar.src = objekFoto;
                }

                aturFoto('siap');
                unggahFoto();
            }, 'image/jpeg', .8);
        });

        if (! window.isSecureContext) {
            mulaiBtn?.classList.add('d-none');
            tulis('Kamera hanya aktif lewat HTTPS atau localhost. Isi Nomor Buku Anggota.');
        } else if (navigator.permissions) {
            navigator.permissions.query({ name: 'camera' })
                .then((izin) => {
                    if (izin.state === 'granted') {
                        mulai();
                    }
                })
                .catch(() => {});
        }
    }

    siapkanTte();

    // D-032: koneksi putus = pemindaian berhenti, tanpa antrean offline.
    const perbaruiKoneksi = () => {
        const putus = ! navigator.onLine;

        document.getElementById('statusKoneksi')?.classList.toggle('d-none', ! putus);

        const tombol = document.getElementById('tombolPresensi');

        if (tombol) {
            tombol.disabled = putus;
        }
    };

    window.addEventListener('online', perbaruiKoneksi);
    window.addEventListener('offline', perbaruiKoneksi);
    document.addEventListener('livewire:navigated', perbaruiKoneksi);
    perbaruiKoneksi();

    // Simpan: satu jalur lewat tombol, bukan submit form, supaya tanda tangan ikut terkirim sekali.
    // Delegasi di document supaya tetap hidup meski tombol dirender ulang Livewire.
    if (! window.eratSimpanTerpasang) {
        window.eratSimpanTerpasang = true;

        document.addEventListener('click', (event) => {
            if (! event.target.closest('#tombolPresensi')) {
                return;
            }

            if (typeof window.eratAmbilTte === 'function') {
                window.eratAmbilTte();
            } else {
                $wire.scan(); // Mode 2x tahap pulang: tanpa tanda tangan.
            }
        });
    }

    // Peserta berikutnya / kembali ke pindai: buang pratinjau lama agar tidak tertukar.
    ['scanner-siap', 'presensi-dicatat'].forEach((nama) => {
        window.Livewire?.on?.(nama, () => window.dispatchEvent(new Event('erat-foto-bersih')));
    });
</script>
@endscript
