<?php

namespace App\Services;

use App\Models\DoorprizeHadiah;
use App\Models\DoorprizePemenang;
use App\Models\KasScanner;
use App\Models\LogUndangan;
use App\Models\Peserta;
use App\Models\Presensi;
use App\Models\Rapat;
use App\Models\Shu;
use App\Models\TransportPembayaran;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * FR-011: satu tempat menghitung angka laporan supaya halaman dan ekspor XLSX
 * tidak pernah berbeda. Bagian per role mengikuti ROLE_PERMISSION_MATRIX
 * ("Laporan semua": Admin semua, Keuangan kas & transport, Helpdesk terbatas).
 */
final class Laporan
{
    public const SEMUA_BAGIAN = ['peserta', 'undangan', 'presensi', 'kas', 'kuorum', 'shu', 'doorprize'];

    private const AKSES = [
        'admin' => self::SEMUA_BAGIAN,
        'keuangan' => ['presensi', 'kas', 'kuorum'],
        'helpdesk' => ['peserta', 'undangan'],
    ];

    /** Halaman rinci per baris yang boleh dibuka role (FR-011). */
    private const AKSES_RINCI = [
        'admin' => ['presensi', 'undangan', 'kas', 'doorprize'],
        'keuangan' => ['presensi', 'kas'],
        'helpdesk' => ['undangan'],
    ];

    /**
     * @return array<int, string>
     */
    public function bagian(string $role): array
    {
        return self::AKSES[$role] ?? [];
    }

    /**
     * Halaman rinci yang boleh dibuka role; Scanner dan role tak dikenal → kosong (403 di controller).
     *
     * @return array<int, string>
     */
    public function bagianRinci(string $role): array
    {
        return self::AKSES_RINCI[$role] ?? [];
    }

    public function bolehRinci(string $role, string $bagian): bool
    {
        return in_array($bagian, $this->bagianRinci($role), true);
    }

    /**
     * Query rinci per baris untuk halaman laporan. Dikembalikan sebagai Builder
     * supaya controller dapat menambah pencarian/filter dan paginasi tanpa
     * menghitung ulang angka di tempat lain.
     */
    public function rinci(Rapat $rapat, string $bagian): Builder
    {
        return match ($bagian) {
            'presensi' => Presensi::query()
                ->join('peserta', 'peserta.id', '=', 'presensi.peserta_id')
                ->join('anggota', 'anggota.id', '=', 'peserta.anggota_id')
                ->leftJoin('rapat_transport_tier', 'rapat_transport_tier.id', '=', 'presensi.tier_id')
                ->leftJoin('users', 'users.id', '=', 'presensi.dicatat_oleh')
                ->leftJoin('transport_pembayaran', 'transport_pembayaran.peserta_id', '=', 'presensi.peserta_id')
                ->leftJoin('users as pembayar', 'pembayar.id', '=', 'transport_pembayaran.dibayar_oleh')
                ->where('peserta.rapat_id', $rapat->id)
                ->select('presensi.*', 'anggota.no_anggota', 'anggota.nama', 'anggota.kategori_anggota',
                    'rapat_transport_tier.potongan as tier_potongan', 'users.name as petugas',
                    'pembayar.name as pembayar')
                ->orderBy('anggota.no_anggota'),
            'undangan' => Peserta::query()
                ->join('anggota', 'anggota.id', '=', 'peserta.anggota_id')
                ->join('log_undangan', function ($join): void {
                    // Satu baris per anggota: aksi terakhir (id terbesar), bukan tiap kirim/cetak.
                    $join->on('log_undangan.peserta_id', '=', 'peserta.id')
                        ->whereRaw('log_undangan.id = (SELECT MAX(l2.id) FROM log_undangan l2 WHERE l2.peserta_id = peserta.id AND l2.rapat_id = peserta.rapat_id)');
                })
                ->leftJoin('users', 'users.id', '=', 'log_undangan.petugas_user_id')
                ->where('peserta.rapat_id', $rapat->id)
                ->where(function ($q): void {
                    // Hanya yang benar-benar diundang (punya riwayat) atau sudah Verified.
                    $q->where('peserta.status_verifikasi', Peserta::VERIFIED)
                        ->orWhereNotNull('log_undangan.id');
                })
                ->select('peserta.status_verifikasi', 'anggota.no_anggota', 'anggota.nama',
                    'log_undangan.metode', 'log_undangan.status as status_kirim',
                    'log_undangan.waktu_aksi', 'users.name as petugas')
                ->orderBy('anggota.no_anggota'),
            'kas' => TransportPembayaran::query()
                ->join('peserta', 'peserta.id', '=', 'transport_pembayaran.peserta_id')
                ->join('anggota', 'anggota.id', '=', 'peserta.anggota_id')
                ->leftJoin('kas_scanner', 'kas_scanner.id', '=', 'transport_pembayaran.kas_scanner_id')
                ->leftJoin('users', 'users.id', '=', 'transport_pembayaran.dibayar_oleh')
                ->where('peserta.rapat_id', $rapat->id)
                ->select('transport_pembayaran.*', 'anggota.no_anggota', 'anggota.nama', 'users.name as scanner')
                ->orderByDesc('transport_pembayaran.dibayar_pada'),
            'doorprize' => DoorprizePemenang::query()
                ->join('peserta', 'peserta.id', '=', 'doorprize_pemenang.peserta_id')
                ->join('anggota', 'anggota.id', '=', 'peserta.anggota_id')
                ->where('doorprize_pemenang.rapat_id', $rapat->id)
                ->select('doorprize_pemenang.*', 'anggota.no_anggota', 'anggota.nama')
                ->orderByDesc('doorprize_pemenang.id'),
            default => throw new InvalidArgumentException("Bagian rinci tidak dikenal: {$bagian}"),
        };
    }

    /**
     * @return array<int, string>
     */
    public function kolomRinci(string $bagian): array
    {
        return match ($bagian) {
            'presensi' => ['NBA', 'Nama', 'Kategori', 'Jam Datang', 'Jam Pulang', 'Potongan Tier', 'Transport', 'Resi', 'Dicatat Oleh', 'Dibayar Oleh'],
            'undangan' => ['NBA', 'Nama', 'Status Verifikasi', 'Metode Terakhir', 'Status Terakhir', 'Aksi Terakhir', 'Petugas'],
            'kas' => ['Waktu', 'NBA', 'Nama', 'Nominal', 'Scanner', 'Resi'],
            'doorprize' => ['NBA', 'Nama', 'Hadiah', 'Hasil', 'Waktu'],
            default => [],
        };
    }

    /**
     * Satu baris per bagian rinci untuk ekspor XLSX. Angka diambil dari Builder
     * yang sama dengan halaman, sehingga keduanya tidak dapat berbeda.
     *
     * @return array<int, array<int, mixed>>
     */
    public function barisRinci(Rapat $rapat, string $bagian): array
    {
        return $this->rinci($rapat, $bagian)->get()->map(fn ($b) => match ($bagian) {
            'presensi' => [
                $b->no_anggota, $b->nama, $this->labelKategori($b->kategori_anggota),
                $b->datang_at?->format('H:i:s'), $b->pulang_at?->format('H:i:s') ?? '-',
                (float) ($b->tier_potongan ?? 0),
                $b->nominalTransport($rapat) ?? $b->labelTransport($rapat),
                $b->kode_resi ?? '-', $b->petugas ?? '-', $b->pembayar ?? '-',
            ],
            'undangan' => [
                $b->no_anggota, $b->nama, ucfirst($b->status_verifikasi),
                $b->metode === null ? '-' : ($b->metode === 'wa' ? 'WhatsApp' : 'Cetak'),
                $b->status_kirim ?? '-', $b->waktu_aksi ?? '-', $b->petugas ?? '-',
            ],
            'kas' => [
                $b->dibayar_pada?->format('d/m/Y H:i'), $b->no_anggota, $b->nama,
                (float) $b->nominal, $b->scanner ?? '-', $b->kode_resi,
            ],
            'doorprize' => [
                $b->no_anggota, $b->nama, $b->nama_hadiah_snapshot ?? '-',
                $b->hasil === DoorprizePemenang::MENANG ? 'Menang' : 'Gugur',
                $b->created_at?->format('d/m/Y H:i'),
            ],
        })->all();
    }

    /**
     * Ringkasan per Scanner untuk halaman kas rinci (bagian atas tabel).
     *
     * @return array<int, array<string, mixed>>
     */
    public function ringkasKas(Rapat $rapat): array
    {
        return $this->kas($rapat);
    }

    private function labelKategori(string $kategori): string
    {
        return ucfirst($kategori);
    }

    /**
     * @param  array<int, string>  $bagian
     * @return array<string, mixed>
     */
    public function rekap(Rapat $rapat, array $bagian): array
    {
        $rekap = [];

        foreach ($bagian as $nama) {
            $rekap[$nama] = match ($nama) {
                'peserta' => $this->peserta($rapat),
                'undangan' => $this->undangan($rapat),
                'presensi' => $this->presensi($rapat),
                'kas' => $this->kas($rapat),
                'kuorum' => (new Kuorum)->hitung($rapat),
                'shu' => $this->shu(),
                'doorprize' => $this->doorprize($rapat),
            };
        }

        return $rekap;
    }

    /**
     * @return array<string, int>
     */
    private function peserta(Rapat $rapat): array
    {
        $dasar = Peserta::query()->where('rapat_id', $rapat->id);

        return [
            'total' => (clone $dasar)->count(),
            'layak' => (clone $dasar)->where('hasil_kelayakan', Peserta::LAYAK)->count(),
            'tidak_layak' => (clone $dasar)->where('hasil_kelayakan', Peserta::TIDAK_LAYAK)->count(),
            'verified' => (clone $dasar)->where('status_verifikasi', Peserta::VERIFIED)->count(),
            'rejected' => (clone $dasar)->where('status_verifikasi', Peserta::REJECTED)->count(),
            'pending' => (clone $dasar)->where('status_verifikasi', Peserta::PENDING)->count(),
        ];
    }

    /**
     * @return array{total: int, per_petugas: array<int, array<string, mixed>>}
     */
    private function undangan(Rapat $rapat): array
    {
        $perPetugas = LogUndangan::query()
            ->join('users', 'users.id', '=', 'log_undangan.petugas_user_id')
            ->where('log_undangan.rapat_id', $rapat->id)
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name')
            ->selectRaw("users.name as petugas, COUNT(*) as total,
                SUM(log_undangan.metode = 'wa') as wa,
                SUM(log_undangan.metode = 'cetak') as cetak")
            ->get()
            ->map(fn ($baris) => [
                'petugas' => (string) $baris->petugas,
                'wa' => (int) $baris->wa,
                'cetak' => (int) $baris->cetak,
                'total' => (int) $baris->total,
            ])
            ->all();

        return [
            'total' => array_sum(array_column($perPetugas, 'total')),
            'per_petugas' => $perPetugas,
        ];
    }

    /**
     * Kehadiran per petugas dan uang yang benar-benar dibayar. `dibayar` diambil
     * dari transport_pembayaran (bukan nominal terkunci), sehingga Mode 2x yang
     * belum pulang tidak dihitung sebagai uang keluar.
     *
     * @return array{dua_kali: bool, datang: int, pulang: int, belum_pulang: int, dibayar: float, per_petugas: array<int, array<string, mixed>>}
     */
    private function presensi(Rapat $rapat): array
    {
        $perPetugas = Presensi::query()
            ->join('peserta', 'peserta.id', '=', 'presensi.peserta_id')
            ->leftJoin('users', 'users.id', '=', 'presensi.dicatat_oleh')
            ->where('peserta.rapat_id', $rapat->id)
            ->groupBy('users.id', 'users.name')
            ->orderBy('users.name')
            ->selectRaw('users.name as petugas, COUNT(*) as datang,
                SUM(presensi.pulang_at IS NOT NULL) as pulang')
            ->get()
            ->map(fn ($baris) => [
                'petugas' => (string) ($baris->petugas ?? '-'),
                'datang' => (int) $baris->datang,
                'pulang' => (int) $baris->pulang,
                'belum_pulang' => (int) $baris->datang - (int) $baris->pulang,
            ])
            ->all();

        $dibayar = (float) TransportPembayaran::query()
            ->join('peserta', 'peserta.id', '=', 'transport_pembayaran.peserta_id')
            ->where('peserta.rapat_id', $rapat->id)
            ->sum('transport_pembayaran.nominal');

        return [
            'dua_kali' => $rapat->mode_presensi === '2x',
            'datang' => array_sum(array_column($perPetugas, 'datang')),
            'pulang' => array_sum(array_column($perPetugas, 'pulang')),
            'belum_pulang' => array_sum(array_column($perPetugas, 'belum_pulang')),
            'dibayar' => $dibayar,
            'per_petugas' => $perPetugas,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function kas(Rapat $rapat): array
    {
        return KasScanner::query()
            ->with('scanner')
            ->where('rapat_id', $rapat->id)
            ->get()
            ->map(fn (KasScanner $kas) => [
                'scanner' => $kas->scanner?->name ?? '-',
                'kas_awal' => (float) $kas->kas_awal,
                'terbayar' => $kas->terbayar(),
                'sisa' => $kas->sisa(),
                'sisa_fisik' => $kas->sisa_fisik === null ? null : (float) $kas->sisa_fisik,
                'selisih' => $kas->sisa_fisik === null ? null : round((float) $kas->sisa_fisik - $kas->sisa(), 2),
                'status' => $kas->labelStatus(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function shu(): array
    {
        return Shu::query()
            ->groupBy('tahun_buku')
            ->orderByDesc('tahun_buku')
            ->selectRaw('tahun_buku, COUNT(*) as jumlah,
                COALESCE(SUM(balas_jasa_saham), 0) as saham,
                COALESCE(SUM(balas_jasa_pinjaman), 0) as pinjaman')
            ->get()
            ->map(fn ($baris) => [
                'tahun_buku' => (int) $baris->tahun_buku,
                'jumlah' => (int) $baris->jumlah,
                'saham' => (float) $baris->saham,
                'pinjaman' => (float) $baris->pinjaman,
                'total' => (float) $baris->saham + (float) $baris->pinjaman,
            ])
            ->all();
    }

    /**
     * @return array{menang: int, gugur: int, hadiah: array<int, array<string, mixed>>, pemenang: array<int, array<string, mixed>>}
     */
    private function doorprize(Rapat $rapat): array
    {
        $semua = DoorprizePemenang::query()
            ->with('peserta.anggota')
            ->where('rapat_id', $rapat->id)
            ->orderBy('id')
            ->get();

        $pemenang = $semua->where('hasil', DoorprizePemenang::MENANG)
            ->map(fn (DoorprizePemenang $baris) => [
                'hadiah' => $baris->nama_hadiah_snapshot ?? '-',
                'nama' => $baris->peserta?->anggota?->nama ?? '-',
                'nba' => $baris->peserta?->anggota?->nbaTampil() ?? '-',
            ])
            ->values()
            ->all();

        $hadiah = DoorprizeHadiah::query()
            ->where('rapat_id', $rapat->id)
            ->withCount(['hasil as terisi' => fn ($query) => $query->where('hasil', DoorprizePemenang::MENANG)])
            ->orderBy('id')
            ->get()
            ->map(fn (DoorprizeHadiah $baris) => [
                'nama' => $baris->nama,
                'jumlah' => $baris->jumlah,
                'terisi' => $baris->terisi,
                'sisa' => max(0, $baris->jumlah - $baris->terisi),
            ])
            ->all();

        return [
            'menang' => count($pemenang),
            'gugur' => $semua->where('hasil', DoorprizePemenang::GUGUR)->count(),
            'hadiah' => $hadiah,
            'pemenang' => $pemenang,
        ];
    }
}
