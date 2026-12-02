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

{{-- Papan kuorum publik: cincin persentase, status, bar target, dan tiga kartu angka. --}}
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
            $posisiTarget = $kuorum['populasi'] === 0
                ? 0
                : min(96, max(4, round($kuorum['target'] / $kuorum['populasi'] * 100, 1)));
        @endphp

        <div class="erat-quorum-rapat">
            <p class="judul">{{ $rapat->judul }}</p>
            <p class="meta">
                <i class="ti ti-clock" aria-hidden="true"></i>
                Presensi {{ $rapat->jam_mulai_presensi }} WIB · {{ $rapat->labelModePresensi() }}
            </p>
        </div>

        <div class="erat-quorum-donut" style="--erat-persen: {{ $busur }}"
             role="img"
             aria-label="{{ number_format($persen, 1, ',', '.') }} persen dari {{ $kuorum['populasi'] }} anggota sudah hadir">
            <div class="erat-quorum-donut-isi">
                <span class="erat-quorum-persen">{{ number_format($persen, 1, ',', '.') }}%</span>
                <span class="erat-quorum-rasio">{{ $kuorum['hadir'] }} / {{ $kuorum['populasi'] }}</span>
            </div>
        </div>

        <p class="erat-quorum-status">
            <i class="ti {{ $kuorum['tercapai'] ? 'ti-circle-check' : 'ti-clock-exclamation' }}" aria-hidden="true"></i>
            {{ $kuorum['tercapai'] ? 'Kuorum terpenuhi' : 'Belum kuorum' }}
        </p>

        <div class="erat-quorum-bar" role="progressbar" aria-label="Progres kuorum"
             aria-valuenow="{{ $kuorum['hadir'] }}" aria-valuemin="0" aria-valuemax="{{ max($kuorum['populasi'], 1) }}">
            <div class="erat-quorum-bar-isi" style="width: {{ $busur }}%"></div>
            <span class="erat-quorum-bar-tanda" style="left: {{ $posisiTarget }}%">
                <span>Target {{ $kuorum['target'] }}</span>
            </span>
        </div>

        <div class="erat-quorum-stats">
            <div class="erat-quorum-stat is-hadir">
                <p class="erat-quorum-stat-label">Hadir</p>
                <p class="erat-quorum-stat-angka">{{ $kuorum['hadir'] }}</p>
            </div>
            <div class="erat-quorum-stat is-target">
                <p class="erat-quorum-stat-label">Target kuorum</p>
                <p class="erat-quorum-stat-angka">{{ $kuorum['target'] }}</p>
            </div>
            <div class="erat-quorum-stat is-kurang">
                <p class="erat-quorum-stat-label">Belum hadir</p>
                <p class="erat-quorum-stat-angka">{{ max(0, $kuorum['populasi'] - $kuorum['hadir']) }}</p>
            </div>
        </div>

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
    @endif
</div>
