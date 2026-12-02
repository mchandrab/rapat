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

    /** Tahap panggung undian di sisi klien: siap → berputar → kandidat. */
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
        if ($this->kandidatId !== null) {
            $this->konfirmasi = true;
        }
    }

    public function putuskan(bool $masihAda): void
    {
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

{{-- Layar undian panggung: tampilan mengikuti referensi, angka dan pemenang tetap
     dari server. Drum hanya animasi; kandidat sudah dipilih server sebelum berputar. --}}
<div>
    @if ($rapat === null)
        <div class="dp-alert mb-0">Belum ada rapat. Admin perlu menyiapkan rapat lebih dulu.</div>
    @else
        @unless ($bolehUndi)
            <div class="dp-alert">Undian hanya tersedia saat Verifikasi setelah presensi dibuka atau saat rapat Berlangsung.</div>
        @endunless
        @error('doorprize')<div class="dp-alert dp-alert-danger">{{ $message }}</div>@enderror
        @error('hadiah')<div class="dp-alert dp-alert-danger">{{ $message }}</div>@enderror

        <div class="dp-toolbar">
            <div class="dp-select">
                <label for="pilih-hadiah">Hadiah</label>
                <select id="pilih-hadiah" wire:model="hadiahId" @disabled($kandidat !== null || $tahap === 'berputar')>
                    <option value="">Pilih hadiah</option>
                    @foreach ($aktif as $hadiah)
                        <option value="{{ $hadiah->id }}">{{ $hadiah->nama }} — sisa {{ $hadiah->jumlah - $hadiah->terisi }}</option>
                    @endforeach
                </select>
            </div>
            <span class="dp-chip"><i class="ti ti-users" aria-hidden="true"></i>{{ $jumlahKandidat }} peserta siap diundi</span>
            <span class="dp-chip"><i class="ti ti-trophy" aria-hidden="true"></i>{{ $menang->count() }} pemenang</span>
            <button type="button" class="dp-chip dp-chip-tombol" data-erat-data>
                <i class="ti ti-table" aria-hidden="true"></i>Data Pemenang
            </button>
        </div>

        @if ($aktif->isEmpty())
            <div class="dp-alert">Tidak ada hadiah yang masih tersedia.</div>
        @endif

        <div class="dp-grid">
            <section>
                <div class="dp-drum {{ $kandidat === null ? '' : 'is-kandidat' }}"
                     data-erat-drum
                     data-boleh="{{ $bolehUndi && $aktif->isNotEmpty() && $jumlahKandidat > 0 && $kandidat === null ? '1' : '0' }}">
                    <span class="dp-eyebrow">
                        @if ($tahap === 'berputar')
                            Mengundi…
                        @elseif ($kandidat === null)
                            Siap Mengundi
                        @else
                            Kandidat Terpilih
                        @endif
                    </span>

                    <div class="dp-drum-name {{ $kandidat === null ? 'is-kosong' : '' }}"
                         data-erat-drum-nama
                         data-nama="{{ $kandidat?->anggota?->nama ?? '' }}"
                         data-nba="{{ $kandidat?->anggota?->nbaTampil() ?? '' }}">{{ $kandidat?->anggota?->nama ?? '0000' }}</div>
                    <p class="dp-drum-meta" data-erat-drum-meta>
                        {{ $kandidat === null ? 'Pilih hadiah, lalu mulai pengundian.' : $kandidat->anggota?->nbaTampil() }}
                    </p>

                    <div class="dp-actions">
                        @if ($kandidat === null)
                            <button type="button" class="dp-btn dp-btn-primary" data-erat-mulai
                                    wire:loading.attr="disabled"
                                    @disabled(! $bolehUndi || $aktif->isEmpty() || $jumlahKandidat === 0)>
                                <i class="ti ti-bolt" aria-hidden="true"></i><span data-erat-mulai-label>UNDI SEKARANG</span>
                            </button>
                        @else
                            <button type="button" class="dp-btn dp-btn-sah" wire:click="sah">
                                <i class="ti ti-check" aria-hidden="true"></i>Sah &amp; Simpan
                            </button>
                            <button type="button" class="dp-btn dp-btn-gugur" wire:click="putuskan(false)">
                                <i class="ti ti-user-off" aria-hidden="true"></i>Gugur / Ulang
                            </button>
                        @endif
                    </div>

                    @if ($pesan !== '')
                        <p class="dp-note" role="status">{{ $pesan }}</p>
                    @endif

                    <p class="dp-drum-hint">Pemenang dipilih acak oleh server dari peserta hadir. Tekan Spasi untuk mulai.</p>
                </div>
            </section>

            <aside>
                <div class="dp-panel">
                    <div class="dp-panel-head"><span>Riwayat Pemenang</span><span>{{ $menang->count() }}</span></div>
                    <div class="dp-list">
                        @forelse ($menang->reverse() as $baris)
                            <div class="dp-item">
                                <div>
                                    <div class="dp-pemenang-nama">{{ $baris->peserta?->anggota?->nama }}</div>
                                    <div class="dp-pemenang-hadiah">{{ $baris->nama_hadiah_snapshot }}</div>
                                    <div class="dp-pemenang-nba">{{ $baris->peserta?->anggota?->nbaTampil() }}</div>
                                </div>
                                <span class="dp-badge dp-badge-hijau">Sah</span>
                            </div>
                        @empty
                            <div class="dp-empty"><i class="ti ti-crown" aria-hidden="true"></i>Belum ada pemenang.</div>
                        @endforelse
                    </div>
                </div>

                <div class="dp-panel">
                    <div class="dp-panel-head"><span>Hadiah Habis</span><span>{{ $habis->count() }}</span></div>
                    <div class="dp-chips">
                        @forelse ($habis as $hadiah)
                            <span class="dp-badge dp-badge-abu">{{ $hadiah->nama }} · {{ $hadiah->jumlah }}</span>
                        @empty
                            <span class="dp-empty">Belum ada hadiah habis.</span>
                        @endforelse
                    </div>
                </div>

                <div class="dp-panel">
                    <div class="dp-panel-head"><span>Gugur (sudah pulang)</span><span>{{ $gugur->count() }}</span></div>
                    <div class="dp-chips">
                        @forelse ($gugur as $baris)
                            <span class="dp-badge dp-badge-emas">{{ $baris->peserta?->anggota?->nama }}</span>
                        @empty
                            <span class="dp-empty">Tidak ada peserta gugur.</span>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>

        {{-- Modal Data: tabel pemenang nyata dengan ekspor CSV dan salin teks. --}}
        <div class="dp-modal" data-erat-modal hidden>
            <div class="dp-modal-backdrop" data-erat-modal-tutup></div>
            <div class="dp-modal-panel" role="dialog" aria-modal="true" aria-labelledby="judul-data-pemenang">
                <div class="dp-modal-head">
                    <h2 id="judul-data-pemenang">Data Pemenang</h2>
                    <div class="dp-modal-aksi">
                        <button type="button" class="dp-btn dp-btn-kecil" data-erat-csv><i class="ti ti-download" aria-hidden="true"></i>Ekspor CSV</button>
                        <button type="button" class="dp-btn dp-btn-kecil" data-erat-salin><i class="ti ti-copy" aria-hidden="true"></i>Salin Teks</button>
                        <button type="button" class="dp-chip dp-chip-tombol" data-erat-modal-tutup aria-label="Tutup"><i class="ti ti-x" aria-hidden="true"></i></button>
                    </div>
                </div>
                <div class="dp-modal-body">
                    <table class="dp-tabel" data-erat-tabel>
                        <thead>
                            <tr><th>No</th><th>Nama</th><th>NBA</th><th>Hadiah</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($menang as $index => $baris)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $baris->peserta?->anggota?->nama }}</td>
                                    <td>{{ $baris->peserta?->anggota?->nbaTampil() }}</td>
                                    <td>{{ $baris->nama_hadiah_snapshot }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center">Belum ada pemenang.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @if ($kandidat !== null && $konfirmasi)
            <div class="modal modal-blur fade show d-block dp-dialog" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi-doorprize">
                <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content text-center">
                    <div class="modal-header border-0 pb-0">
                        <h2 class="modal-title fs-6 text-uppercase text-secondary" id="judul-konfirmasi-doorprize">Konfirmasi kehadiran</h2>
                    </div>
                    <div class="modal-body">
                        <div class="dp-dialog-nama">{{ $kandidat->anggota?->nama }}</div>
                        <div class="dp-dialog-nba mb-3">{{ $kandidat->anggota?->nbaTampil() }}</div>
                        <div class="fw-bold">Apakah peserta masih ada di ruangan?</div>
                    </div>
                    <div class="modal-footer justify-content-center gap-2 border-0 pt-0">
                        <button type="button" class="btn btn-link me-auto" wire:click="batal">Batal</button>
                        <button type="button" class="btn btn-outline-danger" wire:click="putuskan(false)">Sudah pulang</button>
                        <button type="button" class="btn btn-success" wire:click="putuskan(true)">Masih ada</button>
                    </div>
                </div></div>
            </div>
            <div class="modal-backdrop fade show"></div>
        @endif
    @endif
</div>
