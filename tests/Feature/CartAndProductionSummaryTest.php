<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PreorderPeriod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class CartAndProductionSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_review_and_remove_a_cart_item_before_checkout(): void
    {
        [$period, $product] = $this->createCatalogItem();
        $cartKey = $product->id.':none';

        $this->withSession(['po_cart' => [
            $cartKey => ['product_id' => $product->id, 'variant_id' => null, 'quantity' => 3],
        ]])
            ->get(route('public.po.cart.show', $period->slug))
            ->assertOk()
            ->assertSee('PMH Pin Button')
            ->assertSee('Pin Button')
            ->assertSee('3')
            ->assertSee('Lanjut ke Checkout');

        $this->delete(route('public.po.cart.remove', $period->slug), ['cart_key' => $cartKey])
            ->assertRedirect(route('public.po.cart.show', $period->slug))
            ->assertSessionHas('po_cart', []);

        $this->get(route('public.po.cart.show', $period->slug))
            ->assertOk()
            ->assertSee('Keranjang masih kosong');
    }

    public function test_adding_products_keeps_buyer_on_catalog_and_updates_cart_count_without_confirmation_banner(): void
    {
        [$period, $product] = $this->createCatalogItem();
        $cartKey = $product->id.':none';

        $this->post(route('public.po.cart', $period->slug), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect(route('public.po.home', $period->slug).'#product-'.$product->id);

        $this->assertSame(2, session('po_cart')[$cartKey]['quantity']);

        $this->get(route('public.po.home', $period->slug))
            ->assertOk()
            ->assertSee('aria-label="2 item"', false)
            ->assertDontSee('PMH Pin Button berhasil ditambahkan');

        $this->post(route('public.po.cart', $period->slug), [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertRedirect(route('public.po.home', $period->slug).'#product-'.$product->id);

        $this->assertSame(5, session('po_cart')[$cartKey]['quantity']);

        $this->get(route('public.po.home', $period->slug))
            ->assertOk()
            ->assertSee('aria-label="5 item"', false)
            ->assertDontSee('PMH Pin Button berhasil ditambahkan');
    }

    public function test_checkout_confirmation_does_not_offer_item_removal(): void
    {
        [$period, $product] = $this->createCatalogItem();
        $cartKey = $product->id.':none';

        $this->withSession(['po_cart' => [
            $cartKey => ['product_id' => $product->id, 'variant_id' => null, 'quantity' => 2],
        ]])
            ->get(route('public.po.checkout', $period->slug))
            ->assertOk()
            ->assertSee('Pin Button')
            ->assertSee('PMH Pin Button')
            ->assertDontSee('Hapus');
    }

    public function test_add_to_cart_only_accepts_products_from_the_selected_period(): void
    {
        [$period, $product] = $this->createCatalogItem();
        $otherPeriod = $this->createPeriod('other-period');
        $otherProduct = $this->createProduct($otherPeriod, 'Other Product', 'Sticker Pack');

        $this->post(route('public.po.cart', $period->slug), [
            'product_id' => $otherProduct->id,
            'quantity' => 1,
        ])->assertNotFound();

        $this->assertSame([], session('po_cart', []));
        $this->assertDatabaseMissing('order_items', ['product_id' => $product->id]);
    }

    public function test_buyer_cannot_add_to_cart_after_the_preorder_period_ends(): void
    {
        [$period, $product] = $this->createCatalogItem();
        $period->update(['end_at' => now()->subMinute()]);

        $this->post(route('public.po.cart', $period->slug), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertForbidden();

        $this->assertSame([], session('po_cart', []));
    }

    public function test_admin_production_summary_groups_ordered_quantities_by_category_product_and_variant(): void
    {
        $period = $this->createPeriod();
        $pin = $this->createProduct($period, 'PMH Pin Button', 'Pin Button');
        $keychain = $this->createProduct($period, 'PMH Keychain', 'Keychain');

        $this->createOrderItem($period, $pin, 2);
        $this->createOrderItem($period, $pin, 3);
        $this->createOrderItem($period, $keychain, 2, 'Ryland');
        $this->createOrderItem($period, $keychain, 2, 'Rocky');
        $completedOrder = $this->createOrderItem($period, $pin, 8);
        $completedOrder->update(['order_status' => 'completed']);
        $this->assertDatabaseHas('order_items', ['category_snapshot' => 'Pin Button']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.production-summary'))
            ->assertOk()
            ->assertSee('Rekap Produksi')
            ->assertSee('Total unit perlu dibuat')
            ->assertSee('9')
            ->assertSee('Pin Button')
            ->assertSee('PMH Pin Button')
            ->assertSee('Keychain')
            ->assertSee('Ryland')
            ->assertSee('Rocky')
            ->assertSee('5 unit')
            ->assertSee('4 unit')
            ->assertSee('<div class="display-6 fw-bold">9</div>', false)
            ->assertDontSee('17 unit');
    }

    public function test_admin_can_filter_production_by_period_and_download_an_excel_summary_after_the_po_ends(): void
    {
        $period = $this->createPeriod('expired-market');
        $period->update(['end_at' => now()->subDay()]);
        $product = $this->createProduct($period, 'Expired Period Product', 'Art Print');
        $this->createOrderItem($period, $product, 3);
        $completedOrder = $this->createOrderItem($period, $product, 7);
        $completedOrder->update(['order_status' => 'completed']);

        $otherPeriod = $this->createPeriod('other-market');
        $otherProduct = $this->createProduct($otherPeriod, 'Other Period Product', 'Sticker');
        $this->createOrderItem($otherPeriod, $otherProduct, 5);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.production-summary', ['period_id' => $period->id]))
            ->assertOk()
            ->assertSee('Expired Period Product')
            ->assertSee('3')
            ->assertSee('Test Art Market')
            ->assertDontSee('Other Period Product')
            ->assertDontSee('7 unit');

        $response = $this->actingAs($admin)
            ->get(route('admin.production-summary.export', ['period_id' => $period->id]));

        $response->assertOk()
            ->assertDownload('rekap-produksi-expired-market.xlsx')
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $temporaryFile = tempnam(sys_get_temp_dir(), 'production-summary-');
        file_put_contents($temporaryFile, $response->streamedContent());

        try {
            $sheet = IOFactory::load($temporaryFile)->getActiveSheet();

            $this->assertSame('Test Art Market', $sheet->getCell('B2')->getValue());
            $this->assertSame('Expired Period Product', $sheet->getCell('B6')->getValue());
            $this->assertSame(3, $sheet->getCell('D6')->getValue());
            $this->assertSame(3, $sheet->getCell('D7')->getValue());
        } finally {
            unlink($temporaryFile);
        }
    }

    private function createCatalogItem(): array
    {
        $period = $this->createPeriod();

        return [$period, $this->createProduct($period, 'PMH Pin Button', 'Pin Button')];
    }

    private function createPeriod(string $slug = 'test-market'): PreorderPeriod
    {
        return PreorderPeriod::create([
            'name' => 'Test Art Market',
            'slug' => $slug,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'is_published' => true,
        ]);
    }

    private function createProduct(PreorderPeriod $period, string $name, string $category): Product
    {
        return Product::create([
            'preorder_period_id' => $period->id,
            'name' => $name,
            'slug' => str($name)->slug().'-'.$period->id,
            'category' => $category,
            'description' => 'Test merchandise',
            'base_price' => 15000,
            'is_active' => true,
        ]);
    }

    private function createOrderItem(PreorderPeriod $period, Product $product, int $quantity, ?string $variant = null): Order
    {
        $customer = Customer::create([
            'full_name' => 'Buyer Test',
            'email' => 'buyer-'.$product->id.'-'.$quantity.'-'.uniqid().'@example.test',
            'whatsapp' => '081234567890',
        ]);
        $order = Order::create([
            'preorder_period_id' => $period->id,
            'customer_id' => $customer->id,
            'order_code' => 'PO-'.Str::upper(Str::random(12)),
            'payment_token' => Str::random(64),
            'subtotal' => $product->base_price * $quantity,
            'total' => $product->base_price * $quantity,
            'initial_payment' => $product->base_price * $quantity,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'category_snapshot' => $product->category,
            'variant_name_snapshot' => $variant,
            'unit_price' => $product->base_price,
            'quantity' => $quantity,
            'subtotal' => $product->base_price * $quantity,
        ]);

        return $order;
    }
}
