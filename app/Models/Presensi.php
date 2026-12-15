<?php

namespace App\Models;

use App\Support\Demo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * BR-006/BR-008: kehadiran peserta beserta nominal transport yang berlaku saat itu.
 */
class Presensi extends Model
{
    public const TERSINKRON = 'tersinkron';

    protected $table = 'presensi';

    protected $fillable = [
        'peserta_id',
        'datang_at',
        'pulang_at',
        'dicatat_oleh',
        'foto_path',
        'tte_path',
        'tier_id',
        'nominal_transport_final',
        'kode_resi',
        'status_sinkron',
    ];

    protected $hidden = ['foto_path', 'tte_path'];

    protected function casts(): array
    {
        return [
            'datang_at' => 'datetime',
            'pulang_at' => 'datetime',
            'nominal_transport_final' => 'decimal:2',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(RapatTransportTier::class, 'tier_id');
    }

    /**
     * Nominal yang benar-benar menjadi hak peserta, atau null bila belum/tidak
     * dibayar. D-034: di Mode 2x uang baru keluar saat pulang.
     */
    public function nominalTransport(Rapat $rapat): ?float
    {
        if ($rapat->mode_presensi === '2x' && $this->pulang_at === null) {
            return null;
        }

        $nominal = (float) $this->nominal_transport_final;

        return $nominal > 0 ? $nominal : null;
    }

    /** Label transport untuk laporan; "Hangus" hanya mengikat setelah rapat selesai. */
    public function labelTransport(Rapat $rapat): string
    {
        $nominal = $this->nominalTransport($rapat);

        if ($nominal !== null) {
            return Demo::rupiah($nominal);
        }

        $selesai = in_array($rapat->status, [Rapat::SELESAI, Rapat::DIBATALKAN], true);

        return $rapat->mode_presensi === '2x' && ! $selesai ? 'Belum pulang' : 'Hangus (Rp0)';
    }

    /** Bukti hanya ditautkan bila berkasnya benar-benar ada di disk privat. */
    public function buktiAda(string $jenis): bool
    {
        $path = match ($jenis) {
            'foto' => $this->foto_path,
            'tte' => $this->tte_path,
            default => null,
        };

        return $path !== null && Storage::disk('local')->exists($path);
    }
}
