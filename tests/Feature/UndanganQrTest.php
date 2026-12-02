<?php

namespace Tests\Feature;

use App\Models\Peserta;
use App\Models\Rapat;
use App\Models\User;
use App\Services\PenyiapanPeserta;
use App\Services\VerifikasiPeserta;
use Database\Seeders\AnggotaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 5.5a: undangan cetak berisi QR dari token rapat yang sama (BR-005).
 */
class UndanganQrTest extends TestCase
{
    use RefreshDatabase;

    private Peserta $peserta;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AnggotaSeeder::class);

        $rapat = Rapat::create(array_merge(Rapat::bawaan(), [
            'status' => Rapat::VERIFIKASI,
            'tgl_rapat' => '2026-11-15',
            'alamat_lokasi' => 'Jl. Rukun No. 10, Kota Contoh',
            'tautan_google_maps' => 'https://maps.app.goo.gl/11FgFNfe5FVhPPmq6',
        ]));

        (new PenyiapanPeserta)->siapkan($rapat);

        $this->peserta = Peserta::query()->where('rapat_id', $rapat->id)->orderBy('id')->firstOrFail();

        $verifikasi = new VerifikasiPeserta;
        $verifikasi->verifikasi($this->peserta, User::factory()->create(['role' => 'helpdesk']));

        $this->token = $verifikasi->token($this->peserta->fresh());
    }

    private function sebagai(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_admin_dan_helpdesk_melihat_undangan_berisi_qr(): void
    {
        foreach (['admin', 'helpdesk'] as $role) {
            $this->actingAs($this->sebagai($role))
                ->get(route('undangan.cetak', $this->peserta))
                ->assertOk()
                ->assertSee('Budi Santoso')
                ->assertSee('<svg', false)
                ->assertSee($this->token, false)
                ->assertSee('Jl. Rukun No. 10, Kota Contoh')
                ->assertSee('href="https://maps.app.goo.gl/11FgFNfe5FVhPPmq6"', false)
                ->assertSee('size: 165mm 105mm', false)
                ->assertSee('Cetak Undangan');
        }
    }

    public function test_rapat_formal_mencetak_surat_dan_halaman_digital_tetap_kartu(): void
    {
        $this->peserta->rapat->update(['jenis_undangan' => Rapat::UNDANGAN_FORMAL]);

        $this->actingAs($this->sebagai('admin'))
            ->get(route('undangan.cetak', $this->peserta))
            ->assertOk()
            ->assertSee('KOPERASI KREDIT RUKUN')
            ->assertSee('Perihal')
            ->assertSee('757/KKR-RAK.10/XI/2026')
            ->assertSee('CH/SO/LI')
            ->assertSee('Undangan Rapat Anggota Tahunan')
            ->assertSee('Hormat kami')
            ->assertSee('Lusianus Intarso')
            ->assertSee('Budi Santoso')
            ->assertSee('NBA 020006.000.010.339')
            ->assertSee('Jl. Rukun No. 10, Kota Contoh')
            ->assertSee('Pembahasan dan Pengesahan Program Kerja')
            ->assertSee('<svg', false)
            ->assertSee('Tunjukkan QR ini di meja presensi.')
            ->assertSee('Simpan PDF')
            ->assertSee('size: 215mm 330mm', false)
            ->assertSee('width: 45mm', false)
            ->assertSee('text-align: justify', false)
            ->assertSee('font-size: 12pt', false)
            ->assertSee('font-size: 18pt', false)
            ->assertSee('font-size: 11pt', false)
            ->assertDontSee('size: 165mm 105mm', false);

        $this->get(route('undangan.publik', $this->token))
            ->assertOk()
            ->assertSee('size: 165mm 105mm', false)
            ->assertSee('Tunjukkan QR ini di pintu masuk presensi.')
            ->assertDontSee('Simpan PDF')
            ->assertDontSee('size: 215mm 330mm', false);
    }

    public function test_scanner_dan_keuangan_ditolak(): void
    {
        foreach (['scanner', 'keuangan'] as $role) {
            $this->actingAs($this->sebagai($role))
                ->get(route('undangan.cetak', $this->peserta))
                ->assertForbidden();
        }
    }

    public function test_alur_cetak_langsung_memanggil_dialog_print(): void
    {
        $this->actingAs($this->sebagai('helpdesk'))
            ->get(route('undangan.cetak', ['peserta' => $this->peserta, 'print' => 1]))
            ->assertOk()
            ->assertSee("window.addEventListener('load', () => window.print());", false);

        $this->get(route('undangan.publik', $this->token).'?print=1')
            ->assertOk()
            ->assertDontSee('window.print()', false);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('undangan.cetak', $this->peserta))
            ->assertRedirect(route('login'));
    }

    public function test_peserta_belum_verified_tidak_punya_undangan(): void
    {
        $lain = Peserta::query()
            ->where('rapat_id', $this->peserta->rapat_id)
            ->where('id', '!=', $this->peserta->id)
            ->firstOrFail();

        $this->actingAs($this->sebagai('admin'))
            ->get(route('undangan.cetak', $lain))
            ->assertNotFound();
    }

    public function test_qr_berbeda_untuk_peserta_berbeda(): void
    {
        $lain = Peserta::query()
            ->where('rapat_id', $this->peserta->rapat_id)
            ->where('id', '!=', $this->peserta->id)
            ->firstOrFail();

        (new VerifikasiPeserta)->verifikasi($lain, User::factory()->create(['role' => 'helpdesk']));

        $admin = $this->sebagai('admin');

        $satu = $this->actingAs($admin)->get(route('undangan.cetak', $this->peserta))->getContent();
        $dua = $this->actingAs($admin)->get(route('undangan.cetak', $lain))->getContent();

        $this->assertNotSame($satu, $dua);
    }

    public function test_cetak_massal_memuat_satu_iframe_per_peserta_verified(): void
    {
        $lain = Peserta::query()
            ->where('rapat_id', $this->peserta->rapat_id)
            ->where('id', '!=', $this->peserta->id)
            ->firstOrFail();

        (new VerifikasiPeserta)->verifikasi($lain, User::factory()->create(['role' => 'helpdesk']));

        $this->actingAs($this->sebagai('admin'))
            ->get(route('undangan.massal'))
            ->assertOk()
            ->assertSee('Cetak 2 undangan')
            ->assertSee(route('undangan.cetak', ['peserta' => $this->peserta]).'?saja=1', false)
            ->assertSee(route('undangan.cetak', ['peserta' => $lain]).'?saja=1', false);

        // Surat di dalam cetak massal tidak boleh menampilkan tombol aksinya sendiri.
        $this->actingAs($this->sebagai('admin'))
            ->get(route('undangan.cetak', ['peserta' => $this->peserta]).'?saja=1')
            ->assertOk()
            ->assertDontSee('Cetak Undangan');
    }

    public function test_cetak_massal_ditolak_tanpa_peserta_verified(): void
    {
        Peserta::query()->update(['status_verifikasi' => Peserta::PENDING]);

        $this->actingAs($this->sebagai('admin'))
            ->get(route('undangan.massal'))
            ->assertNotFound();
    }

    public function test_nama_berkas_undangan_memakai_nba_dan_nama_anggota(): void
    {
        $this->actingAs($this->sebagai('admin'))
            ->get(route('undangan.cetak', $this->peserta))
            ->assertOk()
            ->assertSee('020006000010339 - Budi Santoso', false);

        $this->assertSame('020006000010339 - Budi Santoso', $this->peserta->anggota->namaBerkasUndangan());
    }

    public function test_helpdesk_dan_role_lain_ditolak_di_cetak_massal(): void
    {
        foreach (['helpdesk', 'scanner', 'keuangan'] as $role) {
            $this->actingAs($this->sebagai($role))
                ->get(route('undangan.massal'))
                ->assertForbidden();
        }
    }
}
