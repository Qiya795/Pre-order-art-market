<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_uses_simple_login_label_and_explains_registration_is_unavailable(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('Kembali')
            ->assertSee('Pendaftaran akun tidak tersedia')
            ->assertDontSee('Admin Login')
            ->assertDontSee('Login Admin');
    }

    public function test_public_account_registration_routes_are_not_available(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_home_page_does_not_show_the_back_button(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="page-back"', false);
    }

    public function test_authenticated_admin_sees_the_responsive_admin_navigation(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Navigasi admin')
            ->assertSee('Periode PO')
            ->assertSee('Produk')
            ->assertSee('Pesanan')
            ->assertSee('Riwayat Pesanan')
            ->assertSee('Rekap Produksi')
            ->assertSee('admin-sidebar-collapsed')
            ->assertSee('Perubahan yang belum disimpan akan hilang')
            ->assertSee('Pesanan Terbaru')
            ->assertDontSee('Menu Utama')
            ->assertDontSee('Kelola Periode PO')
            ->assertDontSee('Kelola Produk');
    }
}
