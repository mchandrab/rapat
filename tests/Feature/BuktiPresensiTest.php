<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Peserta;
use App\Models\Presensi;
use App\Models\Rapat;
use App\Models\User;
use App\Services\PenyiapanPeserta;
use Database\Seeders\AnggotaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fase 5.8 / D-055: bukti foto hanya untuk Admin & Keuangan, selalu dari disk privat.
 */
class BuktiPresensiTest extends TestCase
{
    use RefreshDatabase;

    private Presensi $presensi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(AnggotaSeeder::class);

        $rapat = Rapat::create(array_merge(Rapat::bawaan(), [
            'status' => Rapat::VERIFIKASI,
            'tgl_rapat' => '2026-11-15',
        ]));

        (new PenyiapanPeserta)->siapkan($rapat);

        $peserta = Peserta::query()->where('rapat_id', $rapat->id)->orderBy('id')->firstOrFail();

        Storage::disk('local')->put('presensi/1/1/foto.jpg', 'isi-foto');

        $this->presensi = Presensi::create([
            'peserta_id' => $peserta->id,
            'datang_at' => '2026-11-15 07:10:00',
            'dicatat_oleh' => User::factory()->create(['role' => 'scanner'])->id,
            'foto_path' => 'presensi/1/1/foto.jpg',
            'nominal_transport_final' => 100000,
        ]);
    }

    private function sebagai(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_admin_dan_keuangan_membuka_foto(): void
    {
        foreach (['admin', 'keuangan'] as $role) {
            $this->actingAs($this->sebagai($role))
                ->get(route('presensi.bukti', [$this->presensi, 'foto']))
                ->assertOk()
                ->assertStreamedContent('isi-foto');
        }
    }

    public function test_helpdesk_dan_scanner_ditolak(): void
    {
        foreach (['helpdesk', 'scanner'] as $role) {
            $this->actingAs($this->sebagai($role))
                ->get(route('presensi.bukti', [$this->presensi, 'foto']))
                ->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('presensi.bukti', [$this->presensi, 'foto']))
            ->assertRedirect(route('login'));
    }

    public function test_jenis_bukti_tidak_dikenal_menghasilkan_404(): void
    {
        $this->actingAs($this->sebagai('admin'))
            ->get(route('presensi.bukti', [$this->presensi, 'lainnya']))
            ->assertNotFound();
    }

    public function test_tte_arsip_tidak_dapat_diakses_atau_ditampilkan(): void
    {
        Storage::disk('local')->put('presensi/1/1/tte.png', 'isi-tte');
        DB::table('presensi')
            ->where('id', $this->presensi->id)
            ->update(['tte_path' => 'presensi/1/1/tte.png']);

        $admin = $this->sebagai('admin');

        $this->actingAs($admin)
            ->get(route('presensi.bukti', [$this->presensi, 'tte']))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertDontSee('Tanda tangan')
            ->assertDontSee(route('presensi.bukti', [$this->presensi, 'tte']), false);

        $this->actingAs($admin)
            ->get(route('laporan.rinci', ['bagian' => 'presensi']))
            ->assertOk()
            ->assertDontSee('Tanda Tangan')
            ->assertDontSee(route('presensi.bukti', [$this->presensi, 'tte']), false);

        Storage::disk('local')->assertExists('presensi/1/1/tte.png');
    }

    public function test_berkas_hilang_menghasilkan_404(): void
    {
        Storage::disk('local')->delete('presensi/1/1/foto.jpg');

        $this->actingAs($this->sebagai('admin'))
            ->get(route('presensi.bukti', [$this->presensi, 'foto']))
            ->assertNotFound();
    }

    public function test_halaman_daftar_presensi_menampilkan_tautan_bukti(): void
    {
        $this->actingAs($this->sebagai('keuangan'))
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Rp100.000')
            ->assertDontSee('Tanda tangan')
            ->assertSee(route('presensi.bukti', [$this->presensi, 'foto']), false);

        $this->actingAs($this->sebagai('helpdesk'))
            ->get(route('presensi.index'))
            ->assertForbidden();
    }

    public function test_laporan_rinci_presensi_menampilkan_tombol_foto(): void
    {
        $this->actingAs($this->sebagai('admin'))
            ->get(route('laporan.rinci', ['bagian' => 'presensi']))
            ->assertOk()
            ->assertDontSee('Tanda Tangan')
            ->assertSee('modalBuktiFoto', false)
            ->assertDontSee(route('presensi.bukti', [$this->presensi, 'tte']), false)
            ->assertSee(route('presensi.bukti', [$this->presensi, 'foto']), false)
            ->assertSee('Rp100.000');
    }

    public function test_bukti_tanpa_berkas_tidak_ditautkan(): void
    {
        Storage::disk('local')->delete('presensi/1/1/foto.jpg');

        $this->actingAs($this->sebagai('admin'))
            ->get(route('laporan.rinci', ['bagian' => 'presensi']))
            ->assertOk()
            ->assertDontSee(route('presensi.bukti', [$this->presensi, 'tte']), false)
            ->assertDontSee(route('presensi.bukti', [$this->presensi, 'foto']), false);

        $this->actingAs($this->sebagai('keuangan'))
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertDontSee(route('presensi.bukti', [$this->presensi, 'foto']), false);
    }

    public function test_halaman_presensi_memakai_paginasi_offset_terbaru_dulu(): void
    {
        $rapat = Rapat::create(array_merge(Rapat::bawaan(), [
            'status' => Rapat::VERIFIKASI,
            'tgl_rapat' => '2026-12-15',
        ]));

        for ($i = 1; $i <= 30; $i++) {
            $anggota = Anggota::factory()->create(['nama' => "Anggota {$i}"]);
            $peserta = Peserta::create([
                'rapat_id' => $rapat->id,
                'anggota_id' => $anggota->id,
                'hasil_kelayakan' => Peserta::LAYAK,
                'snapshot_konfigurasi' => [],
            ]);
            Presensi::create([
                'peserta_id' => $peserta->id,
                'datang_at' => now()->startOfDay()->addMinutes($i),
                'dicatat_oleh' => $this->presensi->dicatat_oleh,
                'nominal_transport_final' => 0,
            ]);
        }

        $admin = $this->sebagai('admin');

        $this->actingAs($admin)
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertSee('30 peserta tercatat')
            ->assertSee('Anggota 30')
            ->assertDontSee('Anggota 5')
            ->assertSee('page=2', false);

        $this->actingAs($admin)
            ->get(route('presensi.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Anggota 5')
            ->assertDontSee('Anggota 30');
    }
}
