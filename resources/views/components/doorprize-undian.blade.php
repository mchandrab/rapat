<?php

use App\Models\DoorprizeHadiah;
use App\Models\DoorprizePemenang;
use App\Models\Peserta;
use App\Models\Rapat;
use App\Services\Doorprize;
use Livewire\Component;

new class extends Component
{
    public ?int $hadiahId = null;

    public ?int $kandidatId = null;

    public ?int $kandidatHadiahId = null;

    public string $pesan = '';

    /** Tahap panggung undian: siap → berputar → kandidat. */
    public string $tahap = 'siap';

    /** Dialog wajib "masih ada / sudah pulang" dibuka setelah menekan Sah. */
    public bool $konfirmasi = false;

    public function with(): array
    {
        $rapat = Rapat::query()->latest('id')->first();
        if ($rapat === null) {
            return ['rapat' => null, 'aktif' => collect(), 'habis' => collect(), 'menang' => collect(), 'gugur' => collect(), 'kandidat' => null, 'bolehUndi' => false, 'jumlahKandidat' => 0];
        }

        $hadiah = $rapat->doorprizeHadiah()
            ->withCount(['hasil as terisi' => fn ($query) => $query->where('hasil', DoorprizePemenang::MENANG)])
            ->orderBy('id')
            ->get();
        $hasil = DoorprizePemenang::query()
            ->with('peserta.anggota')
            ->where('rapat_id', $rapat->id)
            ->orderBy('id')
            ->get();

        return [
            'rapat' => $rapat,
            'aktif' => $hadiah->filter(fn ($baris) => $baris->terisi < $baris->jumlah)->values(),
            'habis' => $hadiah->filter(fn ($baris) => $baris->terisi >= $baris->jumlah)->values(),
            'menang' => $hasil->where('hasil', DoorprizePemenang::MENANG)->values(),
            'gugur' => $hasil->where('hasil', DoorprizePemenang::GUGUR)->values(),
            'kandidat' => $this->kandidatId === null ? null : Peserta::query()->with('anggota')->find($this->kandidatId),
            'bolehUndi' => $rapat->status === Rapat::BERLANGSUNG
                || ($rapat->status === Rapat::VERIFIKASI && $rapat->presensi_dibuka_at !== null),
            'jumlahKandidat' => (new Doorprize)->kandidat($rapat)->count(),
        ];
    }

    /** NBA acak dari kandidat hadir sebagai bahan putaran drum; tidak menentukan pemenang. */
    public function bahanPutaran(): array
    {
        $rapat = Rapat::query()->latest('id')->first();
        if ($rapat === null || ! $this->bolehUndi($rapat)) {
            return [];
        }

        return (new Doorprize)->kandidat($rapat)
            ->with('anggota')
            ->inRandomOrder()
            ->limit(30)
            ->get()
            ->map(fn (Peserta $peserta) => $peserta->anggota?->nbaTampil())
            ->filter()
            ->values()
            ->all();
    }

    public function undi(): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $rapat = Rapat::query()->latest('id')->first();
        $hadiah = $rapat?->doorprizeHadiah()->find($this->hadiahId);
        if ($rapat === null) {
            return;
        }
        if ($hadiah === null) {
            $this->addError('hadiah', 'Pilih hadiah yang masih tersedia.');

            return;
        }

        $kandidat = (new Doorprize)->undi($rapat, $hadiah);
        if ($kandidat === null) {
            $this->pesan = 'Tidak ada peserta hadir yang bisa diundi.';
            $this->tahap = 'siap';

            return;
        }

        $this->kandidatId = $kandidat->id;
        $this->kandidatHadiahId = $hadiah->id;
        $this->pesan = '';
        $this->tahap = 'kandidat';
        $this->konfirmasi = false;
        $this->resetValidation();
    }

    /** Membuka dialog wajib sebelum pemenang dicatat. */
    public function sah(): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        if ($this->kandidatId !== null) {
            $this->konfirmasi = true;
        }
    }

    public function putuskan(bool $masihAda): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $rapat = Rapat::query()->latest('id')->first();
        $kandidat = $this->kandidatId === null ? null : Peserta::query()->with('anggota')->find($this->kandidatId);
        $hadiah = $rapat?->doorprizeHadiah()->find($this->kandidatHadiahId);
        if ($rapat === null || $kandidat === null || $hadiah === null) {
            $this->batal();

            return;
        }

        (new Doorprize)->putuskan($rapat, $kandidat, $hadiah, $masihAda);
        $this->pesan = $masihAda
            ? $kandidat->anggota?->nama.' menang '.$hadiah->nama.'.'
            : $kandidat->anggota?->nama.' gugur (sudah pulang).';
        if ($masihAda) {
            $this->dispatch('doorprize-menang');
        }
        $this->kandidatId = null;
        $this->kandidatHadiahId = null;
        $this->tahap = 'siap';
        $this->konfirmasi = false;
    }

    public function batal(): void
    {
        $this->kandidatId = null;
        $this->kandidatHadiahId = null;
        $this->pesan = '';
        $this->tahap = 'siap';
        $this->konfirmasi = false;
    }

    private function bolehUndi(Rapat $rapat): bool
    {
        return $rapat->status === Rapat::BERLANGSUNG
            || ($rapat->status === Rapat::VERIFIKASI && $rapat->presensi_dibuka_at !== null);
    }
};
?>

{{-- Layar undian panggung: tata letak mengikuti referensi desain; angka, hadiah, dan
     pemenang tetap berasal dari server. Drum hanya animasi, kandidat sudah dipilih server. --}}
<div class="dp-isi">
    @if ($rapat === null)
        <main class="dp-panggung">
            <div class="dp-kartu">
                <p class="dp-kosong">Belum ada rapat. Admin perlu menyiapkan rapat lebih dulu.</p>
            </div>
        </main>
    @else
        <main class="dp-panggung">
            <section class="dp-kartu {{ $kandidat !== null ? 'is-pemenang' : ($tahap === 'berputar' ? 'is-berputar' : '') }}"
                     data-erat-drum
                     data-boleh="{{ $bolehUndi && $aktif->isNotEmpty() && $jumlahKandidat > 0 && $kandidat === null ? '1' : '0' }}"
                     data-erat-drum-nama="{{ $kandidat?->anggota?->nama ?? '' }}"
                     data-erat-drum-nba="{{ $kandidat?->anggota?->nbaTampil() ?? '' }}">

                {{-- Kategori hadiah: pilihan nyata dari Master Hadiah. --}}
                <div class="dp-kategori">
                    <span class="dp-kategori-pil">
                        <span class="dp-kategori-label">Hadiah</span>
                        <select id="pilih-hadiah" class="dp-kategori-pilih" wire:model="hadiahId"
                                aria-label="Pilih hadiah" @disabled($kandidat !== null || $tahap === 'berputar')>
                            <option value="">Pilih hadiah</option>
                            @foreach ($aktif as $hadiah)
                                <option value="{{ $hadiah->id }}">{{ $hadiah->nama }} — sisa {{ $hadiah->jumlah - $hadiah->terisi }}</option>
                            @endforeach
                        </select>
                    </span>
                </div>

                {{-- Pil status kecil. --}}
                <div class="dp-status {{ $kandidat !== null ? 'is-kandidat' : ($tahap === 'berputar' ? 'is-mengundi' : '') }}" data-erat-status>
                    @if ($tahap === 'berputar')
                        Mengundi…
                    @elseif ($kandidat === null)
                        Siap Mengundi
                    @else
                        Kandidat Pemenang Terpilih
                    @endif
                </div>

                {{-- Panggung drum: NBA besar, nama muncul saat kandidat terkunci. --}}
                <div class="dp-drum">
                    <div class="dp-ba {{ $kandidat === null ? 'is-kosong' : '' }}" data-erat-drum-ba>{{ $kandidat?->anggota?->nbaTampil() ?? 'NBA-••••' }}</div>
                    <div class="dp-nama {{ $kandidat === null ? 'is-kosong' : '' }}" data-erat-drum-namalabel>
                        {{ $kandidat?->anggota?->nama ?? 'Tekan Mulai Undian' }}
                    </div>
                </div>

                {{-- Notifikasi ringkas pengganti alert. --}}
                <div class="dp-notifikasi" role="status">
                    @error('hadiah')<span class="is-galat">{{ $message }}</span>@enderror
                    @error('doorprize')<span class="is-galat">{{ $message }}</span>@enderror
                    @unless ($bolehUndi)
                        <span class="is-peringatan">Undian hanya saat Verifikasi setelah presensi dibuka atau saat rapat Berlangsung.</span>
                    @endunless
                    @if ($aktif->isEmpty())
                        <span class="is-peringatan">Tidak ada hadiah yang masih tersedia.</span>
                    @endif
                    @if ($pesan !== '')
                        <span>{{ $pesan }}</span>
                    @endif
                </div>
            </section>
        </main>

        {{-- Bilah kendali bawah: utilitas, tombol utama, validasi pemenang. --}}
        <footer class="dp-kendali">
            <div class="dp-kendali-baris">
                <div class="dp-kendali-kiri">
                    <button type="button" class="dp-tombol-utilitas" data-erat-suara-toggle aria-pressed="true" title="Suara efek">
                        <i class="ti ti-volume" aria-hidden="true"></i><span class="dp-teks-panjang">Suara</span>
                    </button>
                    <button type="button" class="dp-tombol-utilitas" data-erat-data>
                        <i class="ti ti-users" aria-hidden="true"></i><span>Data</span>
                        <span class="dp-pemisah">•</span>
                        <span class="dp-monoteks">{{ $jumlahKandidat }}</span>
                        <span class="dp-lencana">{{ $menang->count() }}</span>
                    </button>
                    <button type="button" class="dp-tombol-utilitas dp-tombol-ikon" onclick="eratGantiTema()" title="Ganti tema terang / gelap">
                        <i class="ti ti-moon dp-ikon-terang" aria-hidden="true"></i>
                        <i class="ti ti-sun dp-ikon-gelap" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="dp-tombol-utilitas dp-tombol-ikon" onclick="eratLayarPenuh()" title="Layar penuh">
                        <i class="ti ti-maximize" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="dp-kendali-tengah">
                    @if ($kandidat === null)
                        <button type="button" class="dp-tombol-utama" data-erat-mulai
                                wire:loading.attr="disabled"
                                @disabled(! $bolehUndi || $aktif->isEmpty() || $jumlahKandidat === 0)>
                            <span data-erat-mulai-label>Mulai Undian</span>
                            <kbd class="dp-spasi">SPASI</kbd>
                        </button>
                    @else
                        <button type="button" class="dp-tombol-utama" data-erat-lanjut disabled>
                            <span>Menunggu Keputusan</span>
                        </button>
                    @endif
                </div>

                <div class="dp-kendali-kanan">
                    <button type="button" class="dp-tombol-gugur" wire:click="putuskan(false)" @disabled($kandidat === null)>
                        <i class="ti ti-refresh" aria-hidden="true"></i><span>Gugur / Ulang</span>
                    </button>
                    <button type="button" class="dp-tombol-sah" wire:click="sah" @disabled($kandidat === null)>
                        <i class="ti ti-check" aria-hidden="true"></i><span>Sah / Simpan</span>
                    </button>
                </div>
            </div>
        </footer>

        {{-- Modal Data: daftar pemenang nyata dengan ekspor CSV dan salin teks. --}}
        <div class="dp-modal" data-erat-modal hidden>
            <div class="dp-modal-latar" data-erat-modal-tutup></div>
            <div class="dp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="judul-data">
                <div class="dp-modal-kepala">
                    <div>
                        <h2 id="judul-data">Data Pemenang eRAT</h2>
                        <p>Daftar pemenang yang sudah disahkan pada rapat ini.</p>
                    </div>
                    <button type="button" class="dp-modal-tutup" data-erat-modal-tutup aria-label="Tutup">
                        <i class="ti ti-x" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="dp-modal-aksi">
                    <button type="button" class="dp-tombol-csv" data-erat-csv>
                        <i class="ti ti-download" aria-hidden="true"></i>Unduh CSV
                    </button>
                    <button type="button" class="dp-tombol-csv is-sekunder" data-erat-salin>
                        <i class="ti ti-copy" aria-hidden="true"></i>Salin Teks
                    </button>
                </div>
                <div class="dp-modal-isi">
                    <table class="dp-tabel" data-erat-tabel>
                        <thead>
                            <tr><th>No</th><th>NBA</th><th>Nama Anggota</th><th>Hadiah</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($menang as $index => $baris)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td class="dp-tabel-nba">{{ $baris->peserta?->anggota?->nbaTampil() }}</td>
                                    <td>{{ $baris->peserta?->anggota?->nama }}</td>
                                    <td>{{ $baris->nama_hadiah_snapshot }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="dp-tabel-kosong">Belum ada pemenang yang disahkan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if ($kandidat !== null && $konfirmasi)
            <div class="dp-dialog" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi">
                <div class="dp-dialog-latar"></div>
                <div class="dp-dialog-panel">
                    <h2 class="dp-dialog-judul" id="judul-konfirmasi">Konfirmasi Kehadiran</h2>
                    <div class="dp-dialog-nama">{{ $kandidat->anggota?->nama }}</div>
                    <div class="dp-dialog-nba">{{ $kandidat->anggota?->nbaTampil() }}</div>
                    <p class="dp-dialog-tanya">Apakah peserta masih ada di ruangan?</p>
                    <div class="dp-dialog-aksi">
                        <button type="button" class="dp-dialog-batal" wire:click="batal">Batal</button>
                        <button type="button" class="dp-dialog-pulang" wire:click="putuskan(false)">Sudah Pulang</button>
                        <button type="button" class="dp-dialog-ada" wire:click="putuskan(true)">Masih Ada</button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
