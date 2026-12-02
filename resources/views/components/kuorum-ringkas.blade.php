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

{{-- Papan kuorum publik: panggung layar acara. Hanya angka agregat dari layanan
     Kuorum; tidak ada kontrol pengubah angka di sisi klien. --}}
<div wire:poll.10s class="erat-quorum-public {{ $rapat !== null && $kuorum['tercapai'] ? 'is-terpenuhi' : '' }}">
    @if ($rapat === null)
        <div class="erat-m3-kosong">
            <i class="ti ti-calendar-off" aria-hidden="true"></i>
            <p>Belum ada rapat yang dapat ditampilkan.</p>
        </div>
    @else
        @php
            $persen = $kuorum['persen'];
            $busur = min(100, max(0, $persen));
            $selisih = $kuorum['hadir'] - $kuorum['target'];
            $posisiTarget = $kuorum['populasi'] === 0
                ? 0
                : min(96, max(4, round($kuorum['target'] / $kuorum['populasi'] * 100, 1)));
        @endphp

        <div class="erat-quorum-head-bar">
            <span class="erat-quorum-agenda">
                <span class="erat-quorum-agenda-label">Agenda</span>
                <span class="erat-quorum-agenda-nilai">{{ $rapat->judul }}</span>
            </span>
            <span class="erat-quorum-jam">
                <span class="erat-live-dot" aria-hidden="true"></span>
                <span data-erat-jam>--:--:-- WIB</span>
            </span>
        </div>

        <p class="erat-quorum-pil {{ $kuorum['tercapai'] ? 'is-sah' : '' }}">
            @if ($kuorum['tercapai'])
                <span class="erat-quorum-pil-titik" aria-hidden="true"></span> Kuorum terpenuhi — rapat sah
            @else
                Menunggu pemenuhan kuorum
            @endif
        </p>

        <div class="erat-quorum-angka">
            <span class="erat-quorum-persen">{{ number_format($persen, 1, ',', '.') }}%</span>
        </div>

        <p class="erat-quorum-syarat">
            Syarat sah rapat minimal
            <strong>{{ $rapat->persen_kuorum }}% + {{ $rapat->tambahan_kuorum }}</strong>
            (<strong>{{ $kuorum['target'] }}</strong> anggota)
        </p>

        <div class="erat-quorum-progres" role="progressbar" aria-label="Progres kuorum"
             aria-valuenow="{{ $kuorum['hadir'] }}" aria-valuemin="0" aria-valuemax="{{ max($kuorum['populasi'], 1) }}">
            <div class="erat-quorum-progres-isi" style="width: {{ $busur }}%"></div>
            <span class="erat-quorum-progres-tanda" style="left: {{ $posisiTarget }}%">
                <span>Batas Sah</span>
            </span>
        </div>

        <div class="erat-quorum-metrik">
            <div class="erat-quorum-metrik-kartu">
                <span class="erat-quorum-metrik-label">Total Anggota</span>
                <span class="erat-quorum-metrik-angka">{{ $kuorum['populasi'] }}</span>
            </div>
            <div class="erat-quorum-metrik-kartu is-hadir">
                <span class="erat-quorum-metrik-label">Hadir</span>
                <span class="erat-quorum-metrik-angka">{{ $kuorum['hadir'] }}</span>
            </div>
            <div class="erat-quorum-metrik-kartu">
                <span class="erat-quorum-metrik-label">{{ $kuorum['tercapai'] ? 'Surplus Kuorum' : 'Kurang Kuorum' }}</span>
                <span class="erat-quorum-metrik-angka {{ $kuorum['tercapai'] ? 'is-sah' : '' }}">
                    {{ $kuorum['tercapai'] ? '+'.$selisih : max(0, $kuorum['target'] - $kuorum['hadir']) }}
                </span>
            </div>
        </div>

        {{-- Teks tetap dipertahankan agar pemeriksaan aksesibilitas dan tes lama tetap berlaku. --}}
        <p class="visually-hidden">
            Target kuorum {{ $kuorum['target'] }} · Belum hadir {{ max(0, $kuorum['populasi'] - $kuorum['hadir']) }} ·
            Rasio {{ $kuorum['hadir'] }} / {{ $kuorum['populasi'] }}
        </p>

        <p class="erat-quorum-catatan">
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
            <div class="erat-quorum-toast" data-erat-toast hidden role="status">
                Selamat! Kuorum rapat telah terpenuhi dan dinyatakan sah.
            </div>
        @endif
    @endif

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
