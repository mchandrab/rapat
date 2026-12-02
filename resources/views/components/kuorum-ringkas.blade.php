<?php

use App\Models\Rapat;
use App\Services\Kuorum;
use Livewire\Component;

new class extends Component
{
    public function with(): array
    {
        $rapat = Rapat::query()->latest('id')->first();

        return [
            'rapat' => $rapat,
            'kuorum' => $rapat === null ? null : (new Kuorum)->hitung($rapat),
        ];
    }
};
?>

{{-- Papan kuorum publik: panggung layar acara yang mengikuti referensi desain.
     Hanya angka agregat dari layanan Kuorum; tidak ada kontrol pengubah angka. --}}
<div wire:poll.10s class="kq-isi">
    @if ($rapat === null)
        <main class="kq-panggung">
            <div class="kq-kartu">
                <p class="kq-kosong">Belum ada rapat yang dapat ditampilkan.</p>
            </div>
        </main>
    @else
        @php
            $persen = $kuorum['persen'];
            $busur = min(100, max(0, $persen));
            $selisih = $kuorum['hadir'] - $kuorum['target'];
            $posisiTarget = $kuorum['populasi'] === 0
                ? 50
                : min(96, max(4, round($kuorum['target'] / $kuorum['populasi'] * 100, 1)));
        @endphp

        <main class="kq-panggung">
            <section class="kq-kartu {{ $kuorum['tercapai'] ? 'is-terpenuhi' : '' }}">
                <p class="kq-kicker">Progres Kuorum eRAT</p>
                <div class="kq-atas">
                    <span class="kq-pil-agenda">
                        <span class="kq-agenda-label">Agenda</span>
                        <span class="kq-agenda-nilai">{{ $rapat->judul }}</span>
                    </span>
                    <span class="kq-jam">
                        <span class="kq-jam-titik" aria-hidden="true"></span>
                        <span data-erat-jam>--:--:-- WIB</span>
                    </span>
                </div>

                <p class="kq-status {{ $kuorum['tercapai'] ? 'is-sah' : '' }}">
                    @if ($kuorum['tercapai'])
                        <span class="kq-status-titik" aria-hidden="true"></span> Kuorum terpenuhi — rapat sah
                    @else
                        Menunggu pemenuhan kuorum
                    @endif
                </p>

                <div class="kq-angka">
                    <span class="kq-persen">{{ number_format($persen, 1, ',', '.') }}</span>
                    <span class="kq-persen-satuan">%</span>
                </div>

                <p class="kq-syarat">
                    Syarat sah rapat minimal
                    <strong>{{ $rapat->persen_kuorum }}% + {{ $rapat->tambahan_kuorum }}</strong>
                    (<strong>{{ $kuorum['target'] }}</strong> anggota)
                </p>

                <div class="kq-progres" role="progressbar" aria-label="Progres kuorum"
                     aria-valuenow="{{ $kuorum['hadir'] }}" aria-valuemin="0" aria-valuemax="{{ max($kuorum['populasi'], 1) }}">
                    <div class="kq-progres-isi" style="width: {{ $busur }}%"></div>
                    <span class="kq-progres-tanda" style="left: {{ $posisiTarget }}%">
                        <span>Batas Sah</span>
                    </span>
                </div>

                <div class="kq-metrik">
                    <div class="kq-metrik-kartu">
                        <span class="kq-metrik-label">Total Anggota</span>
                        <span class="kq-metrik-angka">{{ $kuorum['populasi'] }}</span>
                    </div>
                    <div class="kq-metrik-kartu is-hadir">
                        <span class="kq-metrik-label">Hadir</span>
                        <span class="kq-metrik-angka">{{ $kuorum['hadir'] }}</span>
                    </div>
                    <div class="kq-metrik-kartu">
                        <span class="kq-metrik-label">{{ $kuorum['tercapai'] ? 'Surplus Kuorum' : 'Kurang Kuorum' }}</span>
                        <span class="kq-metrik-angka {{ $kuorum['tercapai'] ? 'is-sah' : '' }}">
                            {{ $kuorum['tercapai'] ? '+'.$selisih : max(0, $kuorum['target'] - $kuorum['hadir']) }}
                        </span>
                    </div>
                </div>

                {{-- Teks tetap dipertahankan agar pemeriksaan aksesibilitas dan tes lama tetap berlaku. --}}
                <p class="visually-hidden">
                    Target kuorum {{ $kuorum['target'] }} · Belum hadir {{ max(0, $kuorum['populasi'] - $kuorum['hadir']) }} ·
                    Rasio {{ $kuorum['hadir'] }} / {{ $kuorum['populasi'] }}
                </p>

                <p class="kq-notifikasi" role="status">
                    @unless ($kuorum['tercapai'])
                        Kurang {{ $kuorum['kekurangan'] }} peserta untuk mencapai kuorum ·
                    @endunless
                    Basis: {{ $rapat->basis_kuorum === 'terverifikasi' ? 'anggota biasa terverifikasi' : 'semua anggota biasa' }} ·
                    @if ($kuorum['jam_tercapai'] !== null)
                        Tercapai {{ $kuorum['jam_tercapai']->format('d/m/Y H:i') }} WIB ·
                    @endif
                    Hanya anggota biasa aktif yang dihitung.
                    @if ($kuorum['hadir_luar_biasa'] > 0)
                        {{ $kuorum['hadir_luar_biasa'] }} anggota luar biasa hadir dan tidak dihitung.
                    @endif
                </p>

                @if ($kuorum['tercapai'])
                    <div class="kq-toast" data-erat-toast hidden role="status">
                        Selamat! Kuorum rapat telah terpenuhi dan dinyatakan sah.
                    </div>
                @endif
            </section>
        </main>
    @endif

    {{-- Bilah kendali bawah: hanya kendali tampilan yang nyata (bukan angka kuorum). --}}
    <footer class="kq-kendali">
        <div class="kq-kendali-baris">
            <div class="kq-kendali-kiri">
                <button type="button" class="kq-tombol-utilitas kq-tombol-ikon" onclick="eratGantiTema()" title="Ganti tema terang / gelap">
                    <i class="ti ti-moon kq-ikon-terang" aria-hidden="true"></i>
                    <i class="ti ti-sun kq-ikon-gelap" aria-hidden="true"></i>
                </button>
                <button type="button" class="kq-tombol-utilitas kq-tombol-ikon" onclick="eratLayarPenuh()" title="Layar penuh">
                    <i class="ti ti-maximize" aria-hidden="true"></i>
                </button>
            </div>
            <span class="kq-catatan">Hanya data agregat · Tidak ada data pribadi</span>
        </div>
    </footer>

    <script>
        (() => {
            const jam = document.querySelector('[data-erat-jam]');
            if (!jam || jam.dataset.eratSiap === '1') return;
            jam.dataset.eratSiap = '1';
            const perbarui = () => {
                jam.textContent = new Date().toLocaleTimeString('id-ID', {
                    hour: '2-digit', minute: '2-digit', second: '2-digit',
                }).replace(/\./g, ':') + ' WIB';
            };
            perbarui();
            setInterval(perbarui, 1000);
        })();
    </script>
</div>
