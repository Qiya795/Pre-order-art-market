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

    public function test_login_back_button_uses_the_home_fallback(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('data-fallback-url="'.route('home').'"', false)
            ->assertSee('data-back-action="fallback"', false);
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
            ->assertDontSee('id="page-back"', false)
            ->assertDontSee('Menu Utama')
            ->assertDontSee('Kelola Periode PO')
            ->assertDontSee('Kelola Produk');
    }

    public function test_admin_order_list_keeps_the_back_button(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('id="page-back"', false);
    }

    public function test_authenticated_admin_pages_are_not_cached_by_the_browser(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertHeaderContains('Cache-Control', 'no-cache')
            ->assertHeaderContains('Cache-Control', 'must-revalidate')
            ->assertHeaderContains('Cache-Control', 'private');
    }

    public function test_dashboard_redirects_to_login_when_requested_after_logout(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.logout'))
            ->assertRedirectToRoute('admin.login');

        $this->get(route('admin.dashboard'))
            ->assertRedirectToRoute('admin.login');
    }
}
