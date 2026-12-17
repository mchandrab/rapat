<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_memiliki_kontrol_tema_dan_aset_tabler(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee('vendor/tabler/tabler.min.css', false)
            ->assertSee('vendor/tabler/tabler-icons.min.css', false)
            ->assertSee('css/erat.css', false)
            ->assertSee('js/theme.js', false);
    }

    public function test_sidebar_mewarisi_tema_halaman(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response
            ->assertOk()
            ->assertSee('data-theme-toggle', false)
            ->assertSee('erat-skip-link', false)
            ->assertSee('<aside class="navbar navbar-vertical navbar-expand-lg"', false)
            ->assertDontSee('<aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">', false);
    }

    public function test_sidebar_mengikuti_struktur_container_tabler(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

        // Tabler menumpuk kolom sidebar lewat aturan > [class^='container']; tanpa ini aside menjadi flex-row.
        $this->assertMatchesRegularExpression(
            '/<aside class="navbar navbar-vertical navbar-expand-lg"[^>]*>\s*<div class="container-fluid">/',
            $html
        );
        $this->assertStringContainsString('<nav class="collapse navbar-collapse" id="sidebar-menu"', $html);

        // Footer harus berada sebelum collapse: mobile menaruhnya di baris atas, desktop memindahkannya ke dasar via order:1.
        $posFooter = strpos($html, 'class="navbar-footer"');
        $posMenu = strpos($html, 'id="sidebar-menu"');
        $this->assertNotFalse($posFooter);
        $this->assertNotFalse($posMenu);
        $this->assertLessThan($posMenu, $posFooter);
    }

    public function test_tombol_tema_berada_di_dalam_menu_pengguna(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

        $posUserMenu = strpos($html, 'aria-label="Menu pengguna"');
        $this->assertNotFalse($posUserMenu);
        $posMenu = strpos($html, '<div class="dropdown-menu">', $posUserMenu);
        $posToggle = strpos($html, 'form-check form-switch mb-0', $posMenu);
        $posLogout = strpos($html, route('logout'), $posMenu);

        $this->assertNotFalse($posMenu);
        $this->assertNotFalse($posToggle);
        $this->assertNotFalse($posLogout);
        $this->assertLessThan($posLogout, $posToggle);
        $this->assertStringContainsString('data-bs-auto-close="outside"', $html);

        // dropdown-item tidak boleh digabung dengan form-switch: padding dropdown-item menghapus
        // padding form-check yang dibutuhkan margin negatif input, sehingga switch terdorong keluar kotak.
        $this->assertStringNotContainsString('form-check form-switch dropdown-item', $html);
        $this->assertStringContainsString('<div class="dropdown-item">', $html);
        $this->assertStringContainsString('class="form-check-input" type="checkbox" data-theme-toggle', $html);
        $this->assertStringContainsString('data-theme-label>Tema terang</span>', $html);
    }

    public function test_tombol_menu_mobile_membuka_sidebar_tanpa_bottom_nav(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('class="navbar-toggler"', $html);
        $this->assertStringContainsString('data-bs-target="#sidebar-menu"', $html);
        $this->assertStringContainsString('aria-controls="sidebar-menu"', $html);
        $this->assertStringNotContainsString('erat-bottom-nav', $html);
    }

    public function test_font_inter_lokal_tersedia(): void
    {
        $this->assertFileExists(public_path('vendor/inter/InterVariable.woff2'));
        $this->assertStringContainsString('font-family: "Inter"', file_get_contents(public_path('css/erat.css')));
    }
}
