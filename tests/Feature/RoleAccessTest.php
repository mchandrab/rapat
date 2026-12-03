<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Rapat;
use App\Models\User;
use Database\Seeders\AnggotaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function halamanPerRole(): array
    {
        return [
            'admin' => ['admin', ['dashboard', 'anggota.index', 'rapat.index', 'verifikasi.index', 'undangan.index', 'kas.index', 'shu.index', 'doorprize.index', 'doorprize.undian', 'audit.index', 'integrasi.index', 'laporan.index'], []],
            'helpdesk' => ['helpdesk', ['dashboard', 'anggota.index', 'verifikasi.index', 'undangan.index', 'laporan.index'], ['shu.index', 'integrasi.index', 'kas.index', 'audit.index', 'kas-saya', 'rekonsiliasi', 'doorprize.index']],
            'scanner' => ['scanner', ['dashboard', 'kas-saya', 'scan', 'akun'], ['anggota.index', 'verifikasi.index', 'undangan.index', 'kas.index', 'shu.index', 'laporan.index']],
            'keuangan' => ['keuangan', ['dashboard', 'kas.index', 'rekonsiliasi', 'laporan.index'], ['anggota.index', 'shu.index', 'integrasi.index', 'verifikasi.index', 'kas-saya', 'doorprize.index']],
        ];
    }

    #[DataProvider('halamanPerRole')]
    public function test_role_hanya_membuka_halamannya(string $role, array $diizinkan, array $ditolak): void
    {
        $user = User::factory()->create(['role' => $role]);

        foreach ($diizinkan as $route) {
            $this->actingAs($user)->get(route($route))->assertOk();
        }

        foreach ($ditolak as $route) {
            $this->actingAs($user)->get(route($route))->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_menu_bawah_scanner_berisi_empat_menu_utama_berurutan(): void
    {
        $scanner = User::factory()->create(['role' => 'scanner']);

        $html = $this->actingAs($scanner)->get(route('dashboard'))->assertOk()->getContent();
        $nav = substr($html, (int) strpos($html, 'class="erat-bottom-nav '));

        $posisi = [];
        foreach (['Dashboard', 'Kas Saya', 'Scan QR', 'Akun'] as $label) {
            $posisi[$label] = strpos($nav, '<span class="erat-bottom-nav-label">'.$label.'</span>');
            $this->assertNotFalse($posisi[$label], "Menu {$label} tidak ada di bottom nav.");
        }

        $urut = $posisi;
        asort($urut);
        $this->assertSame(array_keys($posisi), array_keys($urut));
    }

    #[DataProvider('halamanPerRole')]
    public function test_menu_bawah_memuat_seluruh_menu_role(string $role, array $diizinkan, array $ditolak): void
    {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $response->assertSeeHtml('class="erat-bottom-nav d-lg-none d-print-none"');

        $html = $response->getContent();
        $nav = substr($html, (int) strpos($html, 'class="erat-bottom-nav '));

        foreach (config('menu.'.$role) as $grup) {
            foreach ($grup['items'] as $item) {
                // Submenu rinci tidak masuk bottom nav (hanya di sidebar).
                if (isset($item['params'])) {
                    continue;
                }
                $this->assertStringContainsString(route($item['route']), $nav);
                $this->assertStringContainsString(e($item['label']), $nav);
            }
        }
    }

    public function test_petugas_bisa_masuk_dan_keluar(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => 'password']);

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_dibatasi_lima_percobaan_per_menit(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'salah'])
                ->assertSessionHasErrors('username');
        }

        $this->post('/login', ['username' => $user->username, 'password' => 'salah'])
            ->assertTooManyRequests();
    }

    public function test_login_memakai_username_bukan_email(): void
    {
        $user = User::factory()->create([
            'username' => 'admin.uji',
            'email' => 'legacy@erat.test',
            'password' => 'password',
        ]);

        $this->post('/login', ['email' => 'legacy@erat.test', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/login', ['username' => 'ADMIN.UJI', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_akun_nonaktif_tidak_dapat_login_dan_sesi_aktif_dihentikan(): void
    {
        $user = User::factory()->create([
            'role' => 'scanner',
            'active' => false,
            'password' => 'password',
        ]);

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_helpdesk_tidak_dapat_membuka_atau_menjalankan_presensi(): void
    {
        $helpdesk = User::factory()->create(['role' => 'helpdesk']);

        $this->actingAs($helpdesk)->get(route('kas-saya'))->assertForbidden();
        $this->actingAs($helpdesk)->get(route('presensi.index'))->assertForbidden();
        $this->actingAs($helpdesk)->post(route('kas.terima'))->assertForbidden();

        $this->assertDatabaseCount('presensi', 0);
        $this->assertDatabaseCount('transport_pembayaran', 0);
    }

    public function test_nba_ditampilkan_dengan_titik(): void
    {
        $this->seed(AnggotaSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('anggota.index'))
            ->assertOk()
            ->assertSee('020006.000.010.339');
    }

    public function test_data_anggota_dan_verifikasi_berada_di_satu_halaman(): void
    {
        $this->seed(AnggotaSeeder::class);
        $helpdesk = User::factory()->create(['role' => 'helpdesk']);

        $this->actingAs($helpdesk)->get(route('anggota.index'))
            ->assertOk()
            ->assertSee('Semua Status Keanggotaan')
            ->assertSee('Status Verifikasi')
            ->assertSee('Simpanan Wajib');
    }

    public function test_ringkasan_rapat_dibatasi_sesuai_tugas_role(): void
    {
        Rapat::create(array_merge(Rapat::bawaan(), [
            'judul' => 'Rapat Pembagian Tugas',
            'status' => Rapat::VERIFIKASI,
            'mode_presensi' => '2x',
            'mode_kelayakan' => 'A',
            'transport_dasar' => 125000,
        ]));

        $helpdesk = User::factory()->create(['role' => 'helpdesk']);
        $this->actingAs($helpdesk)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kriteria kelayakan')
            ->assertDontSee('Konfigurasi transport');

        $scanner = User::factory()->create(['role' => 'scanner']);
        $this->actingAs($scanner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mode Presensi 2x (Datang–Pulang)')
            ->assertSee('Presensi belum dibuka Admin')
            ->assertDontSee('Kriteria kelayakan')
            ->assertDontSee('Konfigurasi transport');

        $keuangan = User::factory()->create(['role' => 'keuangan']);
        $this->actingAs($keuangan)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Konfigurasi transport')
            ->assertSee('Rp125.000')
            ->assertDontSee('Kriteria kelayakan');
    }

    public function test_helpdesk_hanya_dapat_mengubah_kolom_pelayanan_dan_keuangan_tidak_dapat_membuka_master(): void
    {
        $anggota = Anggota::factory()->create();
        $helpdesk = User::factory()->create(['role' => 'helpdesk']);

        $this->actingAs($helpdesk)->put(route('anggota.update', $anggota), [
            'no_hp' => '081234567890',
            'email' => null,
            'jenis_anggota' => 'biasa',
            'kategori_anggota' => 'manajemen',
            'status_anggota' => 'aktif',
            'alamat' => 'Alamat pelayanan',
            'nama' => 'Perubahan tanpa izin',
        ])->assertRedirect();

        $keuangan = User::factory()->create(['role' => 'keuangan']);
        $this->actingAs($keuangan)->get(route('anggota.index'))->assertForbidden();
        $this->actingAs($keuangan)->put(route('anggota.update', $anggota), [])->assertForbidden();

        $this->assertNotSame('Perubahan tanpa izin', $anggota->refresh()->nama);
        $this->assertSame('Alamat pelayanan', $anggota->alamat);
    }

    public function test_halaman_integrasi_tidak_menampilkan_secret(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('integrasi.index'))
            ->assertOk()
            ->assertDontSee('secret_ciphertext');
    }

    public function test_sidebar_admin_dibagi_per_bagian_dan_pengaturan_menjadi_satu_menu(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Utama', 'Operasional', 'Pelaporan', 'Sistem'])
            ->assertSee('Pengaturan')
            ->assertSee(route('pengguna.index'), false)
            ->assertDontSee('nav-sistem-pengaturan');

        $this->actingAs($admin)->get(route('integrasi.index'))
            ->assertOk()
            ->assertSee('nav-overflow', false)
            ->assertSee('nav nav-pills flex-nowrap erat-settings-nav', false)
            ->assertSeeInOrder(['Pengguna', 'Integrasi', 'Aplikasi'])
            ->assertSee('nav-link active', false);
    }

    public function test_semua_halaman_pengaturan_memakai_navbar_horizontal_yang_sama(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['pengguna.index', 'integrasi.index', 'pengaturan.aplikasi'] as $route) {
            $this->actingAs($admin)->get(route($route))
                ->assertOk()
                ->assertSee('aria-label="Navigasi pengaturan"', false)
                ->assertSee('nav-overflow', false)
                ->assertSeeInOrder(['Pengguna', 'Integrasi', 'Aplikasi']);
        }
    }

    public function test_sidebar_role_lain_memakai_bagian_sesuai_tugas(): void
    {
        $scanner = User::factory()->create(['role' => 'scanner']);
        $this->actingAs($scanner)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Utama', 'Dashboard', 'Kas Saya', 'Scan QR', 'Akun'])
            ->assertDontSee('Pengaturan');

        $keuangan = User::factory()->create(['role' => 'keuangan']);
        $this->actingAs($keuangan)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Utama', 'Kas &amp; Transport', 'Pelaporan'], false)
            ->assertDontSee('Pengaturan');
    }

    public function test_sidebar_laporan_menampilkan_submenu_sesuai_hak(): void
    {
        // Admin: keempat halaman rinci.
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('laporan.rinci', ['bagian' => 'presensi']), false)
            ->assertSee(route('laporan.rinci', ['bagian' => 'undangan']), false)
            ->assertSee(route('laporan.rinci', ['bagian' => 'kas']), false)
            ->assertSee(route('laporan.rinci', ['bagian' => 'doorprize']), false);

        // Keuangan: presensi & kas, tanpa undangan & doorprize.
        $keuangan = User::factory()->create(['role' => 'keuangan']);
        $nav = $this->actingAs($keuangan)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString(route('laporan.rinci', ['bagian' => 'presensi']), $nav);
        $this->assertStringContainsString(route('laporan.rinci', ['bagian' => 'kas']), $nav);
        $this->assertStringNotContainsString(route('laporan.rinci', ['bagian' => 'undangan']), $nav);
        $this->assertStringNotContainsString(route('laporan.rinci', ['bagian' => 'doorprize']), $nav);

        // Helpdesk: hanya undangan.
        $helpdesk = User::factory()->create(['role' => 'helpdesk']);
        $nav = $this->actingAs($helpdesk)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString(route('laporan.rinci', ['bagian' => 'undangan']), $nav);
        $this->assertStringNotContainsString(route('laporan.rinci', ['bagian' => 'kas']), $nav);
    }

    public function test_sidebar_menandai_hanya_submenu_laporan_yang_dibuka(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Buka halaman rinci kas: hanya item Kas & Transport yang berkelas active.
        $nav = $this->actingAs($admin)
            ->get(route('laporan.rinci', ['bagian' => 'kas']))
            ->assertOk()
            ->getContent();

        $activeKas = preg_replace('/\s+/', '', '<li class="nav-item active"><a class="nav-link" href="'.route('laporan.rinci', ['bagian' => 'kas']).'">');
        $this->assertStringContainsString(
            $activeKas,
            preg_replace('/\s+/', '', $nav),
            'Item Kas & Transport harus ditandai active.'
        );

        // Item submenu lain tidak boleh active bersamaan.
        foreach (['presensi', 'undangan', 'doorprize'] as $lain) {
            $this->assertStringNotContainsString(
                preg_replace('/\s+/', '', '<li class="nav-item active"><a class="nav-link" href="'.route('laporan.rinci', ['bagian' => $lain]).'">'),
                preg_replace('/\s+/', '', $nav),
                "Item {$lain} tidak boleh active saat membuka halaman kas."
            );
        }
    }
}
