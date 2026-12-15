<?php

namespace App\Http\Controllers;

use App\Models\Rapat;
use App\Services\Laporan;
use App\Support\LaporanXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FR-011: laporan rekap per rapat. Bagian yang tampil mengikuti role; ekspor
 * XLSX memakai angka yang sama dari `App\Services\Laporan`.
 *
 * Halaman rinci per baris (presensi, undangan, kas, doorprize) memakai
 * `Laporan::rinci()` dan `Laporan::barisRinci()` supaya layar dan ekspor tak
 * pernah berbeda. Hak akses dicek di server lewat `Laporan::bagianRinci()`.
 */
class LaporanController extends Controller
{
    /** Label halaman rinci untuk judul dan nama berkas. */
    private const JUDUL_RINCI = [
        'presensi' => 'Laporan Presensi',
        'undangan' => 'Laporan Anggota Diundang',
        'kas' => 'Laporan Kas & Transport',
        'doorprize' => 'Laporan Doorprize',
    ];

    /** View Blade per bagian rinci. */
    private const VIEW_RINCI = [
        'presensi' => 'laporan.rinci.presensi',
        'undangan' => 'laporan.rinci.undangan',
        'kas' => 'laporan.rinci.kas',
        'doorprize' => 'laporan.rinci.doorprize',
    ];

    public function index(Request $request, Laporan $laporan): View
    {
        $rapat = $this->rapat($request);
        $bagian = $laporan->bagian($request->user()->role);

        return view('laporan.index', [
            'rapat' => $rapat,
            'daftarRapat' => Rapat::query()->orderByDesc('id')->get(),
            'rekap' => $rapat === null ? [] : $laporan->rekap($rapat, $bagian),
            'bagianRinci' => $laporan->bagianRinci($request->user()->role),
        ]);
    }

    public function rinci(Request $request, Laporan $laporan, string $bagian): View
    {
        $this->pastikanBoleh($request, $laporan, $bagian);

        $rapat = $this->rapat($request);

        return view(self::VIEW_RINCI[$bagian], [
            'bagian' => $bagian,
            'judul' => self::JUDUL_RINCI[$bagian],
            'rapat' => $rapat,
            'daftarRapat' => Rapat::query()->orderByDesc('id')->get(),
            'bagianRinci' => $laporan->bagianRinci($request->user()->role),
            'cari' => $request->string('cari')->trim()->toString(),
            'filter' => $request->string('filter')->toString(),
            'baris' => $rapat === null ? null : $this->baris($request, $laporan, $rapat, $bagian),
            'ringkasKas' => ($rapat !== null && $bagian === 'kas') ? $laporan->ringkasKas($rapat) : [],
        ]);
    }

    public function eksporRinci(Request $request, Laporan $laporan, string $bagian): StreamedResponse
    {
        $this->pastikanBoleh($request, $laporan, $bagian);

        $rapat = $this->rapat($request);

        abort_if($rapat === null, 404, 'Belum ada rapat untuk dilaporkan.');

        $kolom = $laporan->kolomRinci($bagian);
        $isi = $laporan->barisRinci($rapat, $bagian);
        $writer = new Xlsx((new LaporanXlsx)->susunRinci($rapat, self::JUDUL_RINCI[$bagian], $kolom, $isi));

        $namaRapat = Str::slug($rapat->judul) ?: 'rapat-'.$rapat->id;

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $bagian.'-'.$namaRapat.'-'.$rapat->tgl_rapat->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function ekspor(Request $request, Laporan $laporan): StreamedResponse
    {
        $rapat = $this->rapat($request);

        abort_if($rapat === null, 404, 'Belum ada rapat untuk dilaporkan.');

        $rekap = $laporan->rekap($rapat, $laporan->bagian($request->user()->role));
        $writer = new Xlsx((new LaporanXlsx)->susun($rapat, $rekap));

        $namaRapat = Str::slug($rapat->judul) ?: 'rapat-'.$rapat->id;

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, 'laporan-'.$namaRapat.'-'.$rapat->tgl_rapat->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Paginasi + pencarian + filter per bagian, memakai Builder dari service. */
    private function baris(Request $request, Laporan $laporan, Rapat $rapat, string $bagian)
    {
        $query = $laporan->rinci($rapat, $bagian);
        $cari = $request->string('cari')->trim()->toString();
        $filter = $request->string('filter')->toString();

        if ($cari !== '') {
            $angka = preg_replace('/\D/', '', $cari);
            $query->where(function ($q) use ($cari, $angka): void {
                $q->where('anggota.nama', 'like', '%'.$cari.'%');
                if ($angka !== '') {
                    $q->orWhere('anggota.no_anggota', 'like', '%'.$angka.'%');
                }
            });
        }

        // Filter yang sah berbeda per bagian; nilai tak dikenal diabaikan.
        if ($bagian === 'presensi') {
            $duaKali = $rapat->mode_presensi === '2x';

            if ($duaKali && in_array($filter, ['sudah_pulang', 'belum_pulang'], true)) {
                $filter === 'sudah_pulang'
                    ? $query->whereNotNull('presensi.pulang_at')
                    : $query->whereNull('presensi.pulang_at');
            } elseif ($filter === 'hangus') {
                // Hangus = tidak akan pernah dibayar: nominal terkunci Rp0, atau
                // (Mode 2x) tidak pulang sampai rapat Selesai/Dibatalkan.
                $query->where(function ($q) use ($duaKali, $rapat): void {
                    $q->where('presensi.nominal_transport_final', '=', 0);

                    if ($duaKali && in_array($rapat->status, [Rapat::SELESAI, Rapat::DIBATALKAN], true)) {
                        $q->orWhereNull('presensi.pulang_at');
                    }
                });
            }
        }

        if ($bagian === 'undangan' && in_array($filter, ['wa', 'cetak'], true)) {
            $query->where('log_undangan.metode', $filter);
        }

        if ($bagian === 'doorprize' && in_array($filter, ['menang', 'gugur'], true)) {
            $query->where('doorprize_pemenang.hasil', $filter);
        }

        return $query->paginate(25)->withQueryString();
    }

    private function pastikanBoleh(Request $request, Laporan $laporan, string $bagian): void
    {
        abort_unless(isset(self::VIEW_RINCI[$bagian]), 404);
        abort_unless($laporan->bolehRinci($request->user()->role, $bagian), 403);
    }

    private function rapat(Request $request): ?Rapat
    {
        $id = $request->integer('rapat');

        return $id > 0 ? Rapat::query()->find($id) : Rapat::query()->latest('id')->first();
    }
}
