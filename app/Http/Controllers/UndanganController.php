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
     * Undangan digital dari tautan WhatsApp. Token acak menjadi satu-satunya kunci,
     * jadi halaman ini tidak memerlukan login dan hanya membuka satu peserta.
     */
    public function publik(string $token): View
    {
        $peserta = Peserta::query()
            ->where('qr_token_hash', hash('sha256', $token))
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
        ]);
    }
}
