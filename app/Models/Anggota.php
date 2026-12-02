<?php

namespace App\Models;

use App\Support\Nba;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Anggota extends Model
{
    use HasFactory;

    /** D-053: kategori struktur organisasi; hanya `anggota` yang diundi doorprize. */
    public const KATEGORI = ['anggota', 'manajemen', 'pengurus', 'pengawas'];

    protected $table = 'anggota';

    protected $fillable = [
        'no_anggota',
        'nama',
        'no_hp',
        'email',
        'alamat',
        'jenis_anggota',
        'kategori_anggota',
        'status_anggota',
        'tgl_ja',
        'tgl_keluar',
        'simpanan_wajib',
        'kolektibilitas',
        'pinjaman_lancar',
    ];

    protected function casts(): array
    {
        return [
            'tgl_ja' => 'date',
            'tgl_keluar' => 'date',
            'simpanan_wajib' => 'decimal:2',
            'kolektibilitas' => 'integer',
            'pinjaman_lancar' => 'boolean',
        ];
    }

    /**
     * BR-001: pencarian menerima NBA dengan maupun tanpa titik.
     */
    public function scopeCari(Builder $query, ?string $kata): void
    {
        $kata = trim((string) $kata);

        if ($kata === '') {
            return;
        }

        $digit = preg_replace('/[.\s]/', '', $kata);

        $query->where(function (Builder $q) use ($kata, $digit): void {
            $q->where('nama', 'like', "%{$kata}%");

            if ($digit !== '') {
                $q->orWhere('no_anggota', 'like', "%{$digit}%");
            }
        });
    }

    public function nbaTampil(): string
    {
        return Nba::format($this->no_anggota);
    }

    /**
     * Nama berkas undangan saat dicetak/disimpan: `020006000000020 - Agnes Bellin`.
     * Karakter yang merusak nama berkas (mis. `/`, `\`, `:`) diganti spasi.
     */
    public function namaBerkasUndangan(): string
    {
        $nama = trim(preg_replace('/[\\\\\\/:*?"<>|]+/', ' ', (string) $this->nama) ?? '');

        return ($this->no_anggota ?? 'anggota').($nama === '' ? '' : ' - '.$nama);
    }

    public function labelJenis(): string
    {
        return $this->jenis_anggota === 'luar_biasa' ? 'Anggota Luar Biasa' : 'Anggota Biasa';
    }

    public function labelKategori(): string
    {
        return ucfirst((string) $this->kategori_anggota);
    }
}
