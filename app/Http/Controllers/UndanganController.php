<?php

namespace App\Http\Controllers;

use App\Models\Peserta;
use App\Models\Rapat;
use App\Services\VerifikasiPeserta;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\View\View;

/**
 * BR-005: undangan cetak berisi QR rapat. Token yang sama dipakai ulang setiap
 * cetak ulang; tidak ada token baru (D-005).
 */
class UndanganController extends Controller
{
    public function show(Peserta $peserta): View
    {
        return $this->tampilkan($peserta, false, request()->boolean('print'));
    }

    /**
     * Cetak massal: satu surat per peserta Verified pada rapat terbaru. Hanya
     * Admin (D-054); Helpdesk mencetak undangan satuan. Halaman ini murni
     * tampilan dan tidak mencatat apa pun ke Riwayat Undangan.
     */
    public function massal(): View
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $rapat = Rapat::query()->latest('id')->first();

        $peserta = $rapat === null
            ? Peserta::query()->whereRaw('1 = 0')->get()
            : Peserta::query()
                ->with('anggota')
                ->where('rapat_id', $rapat->id)
                ->where('status_verifikasi', Peserta::VERIFIED)
                ->orderBy('anggota_id')
                ->limit(500)
                ->get();

        abort_if($rapat === null || $peserta->isEmpty(), 404, 'Belum ada peserta Verified pada rapat terbaru.');
        $totalVerified = Peserta::query()->where('rapat_id', $rapat->id)->where('status_verifikasi', Peserta::VERIFIED)->count();

        return view('undangan.massal', [
            'rapat' => $rapat,
            'peserta' => $peserta,
            'totalVerified' => $totalVerified,
            'namaBerkas' => 'undangan-'.($rapat->tgl_rapat?->format('Y-m-d') ?? $rapat->id),
            'cetakOtomatis' => request()->boolean('print'),
        ]);
    }

    /**
     * Undangan digital dari tautan WhatsApp. Token acak menjadi satu-satunya kunci,
     * jadi halaman ini tidak memerlukan login dan hanya membuka satu peserta.
     */
    public function publik(string $token): View
    {
        $peserta = Peserta::query()
            ->where('qr_token_hash', hash('sha256', $token))
            ->where('status_verifikasi', Peserta::VERIFIED)
            ->whereHas('rapat', fn ($q) => $q->whereNotIn('status', [Rapat::SELESAI, Rapat::DIBATALKAN]))
            ->firstOrFail();

        return $this->tampilkan($peserta, true, false);
    }

    private function tampilkan(Peserta $peserta, bool $publik, bool $cetakOtomatis): View
    {
        $token = (new VerifikasiPeserta)->token($peserta);

        abort_if($token === null, 404);

        $qr = new QrCode(
            data: $token,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 300,
            margin: 8,
        );

        $peserta = $peserta->load('anggota', 'rapat');

        // D-054: surat formal hanya untuk cetak; tautan digital tetap kartu agar nyaman di ponsel.
        $formal = ! $publik && $peserta->rapat?->jenis_undangan === Rapat::UNDANGAN_FORMAL;

        return view($formal ? 'undangan.formal' : 'undangan.cetak', [
            'peserta' => $peserta,
            'token' => $token,
            'qr' => (new SvgWriter)->write($qr)->getString(),
            'publik' => $publik,
            'cetakOtomatis' => $cetakOtomatis,
            // Dimatikan saat surat dirender di dalam halaman cetak massal agar
            // tombol aksinya tidak ikut tercetak berulang.
            'tanpaAksi' => request()->boolean('saja'),
        ]);
    }
}
