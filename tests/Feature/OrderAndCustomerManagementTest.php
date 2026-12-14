<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PreorderPeriod;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ResetDemoOrdersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderAndCustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_lookup_page_loads_without_requiring_email(): void
    {
        $this->get(route('public.po.status'))
            ->assertOk()
            ->assertSee('Email saat memesan')
            ->assertSee('Ada kendala saat cek pesanan? Chat kami lewat WhatsApp.')
            ->assertSee('href="https://wa.me/6285159997905"', false)
            ->assertSee('bi-telephone-fill')
            ->assertDontSee('Nomor resi');
    }

    public function test_lookup_requires_email_when_search_is_submitted(): void
    {
        $this->post(route('public.po.status.search'), [])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
    }

    public function test_email_search_shows_order_status_without_exposing_buyer_contact_details(): void
    {
        $order = $this->createOrder(['order_status' => 'on_process']);

        $this->post(route('public.po.status.search'), ['email' => 'BUYER@example.test'])
            ->assertOk()
            ->assertSee('On Process (sedang dibuat)')
            ->assertSee('Test Product')
            ->assertSee('Masih ada kendala dengan pesanan? Hubungi kami lewat WhatsApp.')
            ->assertSee('href="https://wa.me/6285159997905"', false)
            ->assertDontSee('081234567890')
            ->assertDontSee($order->order_code);
    }

    public function test_unknown_email_does_not_reveal_order_details(): void
    {
        $this->createOrder();

        $this->post(route('public.po.status.search'), ['email' => 'unknown@example.test'])
            ->assertOk()
            ->assertSee('Belum ada pesanan yang terdaftar dengan email tersebut')
            ->assertSee('Perlu bantuan mencari pesanan? Chat kami lewat WhatsApp.')
            ->assertDontSee('Test Product');
    }

    public function test_checkout_requires_only_name_email_and_whatsapp_and_total_has_no_shipping_fee(): void
    {
        [$period, $product] = $this->checkoutRecords();

        $this->withSession(['po_cart' => $this->cartFor($product, 2)])
            ->post(route('public.po.checkout.store', $period->slug), [
                'full_name' => 'Buyer Test',
                'email' => 'buyer@example.test',
                'whatsapp' => '081234567890',
            ])
            ->assertRedirect();

        $order = Order::with('customer', 'items')->firstOrFail();
        $this->assertSame('Buyer Test', $order->customer->full_name);
        $this->assertSame('buyer@example.test', $order->customer->email);
        $this->assertSame('081234567890', $order->customer->whatsapp);
        $this->assertSame(30000, $order->total);
        $this->assertSame($order->total, $order->initial_payment);
        $this->assertSame(1, $order->items->count());
        $this->assertFalse(Schema::hasColumn('customers', 'address'));
        $this->assertFalse(Schema::hasColumn('customers', 'postal_code'));
        $this->assertFalse(Schema::hasColumn('orders', 'additional_fee'));
        $this->assertFalse(Schema::hasColumn('orders', 'tracking_number'));
    }

    public function test_checkout_rejects_missing_buyer_name_email_and_whatsapp(): void
    {
        [$period, $product] = $this->checkoutRecords();

        $this->withSession(['po_cart' => $this->cartFor($product)])
            ->post(route('public.po.checkout.store', $period->slug), [])
            ->assertSessionHasErrors(['full_name', 'email', 'whatsapp']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_orders_list_combines_buyer_contacts_and_compact_actions(): void
    {
        $order = $this->createOrder();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->customer->full_name)
            ->assertSee($order->customer->email)
            ->assertSee('bi-envelope')
            ->assertSee('bi-whatsapp')
            ->assertSee('href="https://wa.me/6281234567890"', false)
            ->assertSee('aria-label="Tulis email di Gmail untuk '.$order->customer->full_name.'"', false)
            ->assertDontSee($order->customer->whatsapp)
            ->assertDontSee('Data Pembeli')
            ->assertDontSee('Tulis Email di Gmail');
    }

    public function test_admin_can_edit_a_buyers_name_email_and_whatsapp(): void
    {
        $order = $this->createOrder();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Edit Data Pembeli')
            ->assertSee($order->customer->email);

        $this->actingAs($admin)
            ->put(route('admin.orders.customer.update', $order), [
                'full_name' => 'Updated Buyer',
                'email' => 'updated@example.test',
                'whatsapp' => '081111222233',
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success', 'Data pembeli berhasil diperbarui.');

        $this->assertDatabaseHas('customers', [
            'id' => $order->customer_id,
            'full_name' => 'Updated Buyer',
            'email' => 'updated@example.test',
            'whatsapp' => '081111222233',
        ]);
    }

    public function test_admin_cannot_change_a_buyer_to_an_email_used_by_another_buyer(): void
    {
        $customer = $this->createOrder()->customer;
        $otherCustomer = Customer::create([
            'full_name' => 'Other Buyer',
            'email' => 'other@example.test',
            'whatsapp' => '081234567891',
        ]);

        $this->actingAs(User::factory()->create())
            ->put(route('admin.orders.customer.update', $customer->orders()->first()), [
                'full_name' => 'Updated Buyer',
                'email' => $otherCustomer->email,
                'whatsapp' => '081111222233',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'email' => 'buyer@example.test',
        ]);
    }

    public function test_guest_cannot_edit_buyer_contact_details(): void
    {
        $customer = $this->createOrder()->customer;

        $this->get(route('admin.orders.show', $customer->orders()->first()))
            ->assertRedirect(route('admin.login'));

        $this->put(route('admin.orders.customer.update', $customer->orders()->first()), [
            'full_name' => 'Unauthorized Change',
            'email' => 'unauthorized@example.test',
            'whatsapp' => '081111222233',
        ])->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'full_name' => 'Buyer Test',
            'email' => 'buyer@example.test',
        ]);
    }

    public function test_admin_order_list_links_to_available_payment_proofs(): void
    {
        $order = $this->createOrder();
        $proofPath = 'payment-proofs/test-transfer.jpg';
        Storage::disk('local')->put($proofPath, 'test transfer image');
        $order->update(['payment_proof' => $proofPath]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee(route('admin.orders.payment-proof', $order), false)
            ->assertSee('aria-label="Lihat bukti transfer pesanan '.$order->order_code.'"', false);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.payment-proof', $order))
            ->assertOk();
    }

    public function test_admin_order_gmail_action_opens_an_empty_compose_draft_for_the_buyer(): void
    {
        $order = $this->createOrder();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.gmail', $order));

        $response->assertRedirect();
        self::assertSame(
            'https://mail.google.com/mail/',
            parse_url($response->headers->get('Location'), PHP_URL_SCHEME).'://'.parse_url($response->headers->get('Location'), PHP_URL_HOST).parse_url($response->headers->get('Location'), PHP_URL_PATH),
        );
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        $this->assertSame('cm', $query['view']);
        $this->assertSame('1', $query['fs']);
        $this->assertSame($order->customer->email, $query['to']);
        $this->assertArrayNotHasKey('su', $query);
        $this->assertArrayNotHasKey('body', $query);
    }

    public function test_guest_cannot_open_admin_order_gmail_action(): void
    {
        $order = $this->createOrder();

        $this->get(route('admin.orders.gmail', $order))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_continue_editing_orders_after_the_preorder_period_ends(): void
    {
        $order = $this->createOrder(['order_status' => 'on_process']);
        $order->preorderPeriod->update(['end_at' => now()->subDay()]);

        $this->actingAs(User::factory()->create())
            ->put(route('admin.orders.update', $order), [
                'payment_status' => 'pending',
                'order_status' => 'delivered',
            ])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'delivered',
        ]);
    }

    public function test_completing_an_order_moves_it_to_history_without_deleting_it(): void
    {
        $order = $this->createOrder(['order_status' => 'delivered']);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'payment_status' => 'pending',
                'order_status' => 'completed',
            ])
            ->assertRedirect(route('admin.orders.history'));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'order_status' => 'completed']);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_name_snapshot' => 'Test Product']);
        $this->actingAs($admin)
            ->get(route('admin.orders.history'))
            ->assertOk()
            ->assertSee('Riwayat Pesanan')
            ->assertSee($order->order_code);
    }

    public function test_history_export_contains_buyer_and_order_data_without_shipping_columns(): void
    {
        $order = $this->createOrder(['order_status' => 'cancelled']);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.orders.export'));

        $response->assertOk()
            ->assertStreamed()
            ->assertHeader('content-disposition', 'attachment; filename="riwayat-pesanan.csv"');

        $csv = $response->streamedContent();
        $this->assertStringContainsString($order->order_code, $csv);
        $this->assertStringContainsString($order->customer->email, $csv);
        $this->assertStringContainsString('Test Product', $csv);
        $this->assertStringNotContainsString('Ongkir', $csv);
        $this->assertStringNotContainsString('Alamat', $csv);
    }

    public function test_reset_demo_orders_seeder_replaces_buyers_and_orders_with_six_safe_email_examples(): void
    {
        $oldOrder = $this->createOrder();
        $oldCustomerId = $oldOrder->customer_id;

        $this->seed(ResetDemoOrdersSeeder::class);

        $this->assertDatabaseCount('customers', 6);
        $this->assertDatabaseCount('orders', 6);
        $this->assertDatabaseCount('order_items', 6);
        $this->assertDatabaseMissing('customers', ['id' => $oldCustomerId]);
        $this->assertSame(6, Customer::query()
            ->whereIn('email', array_map(fn ($number) => sprintf('buyer%02d@example.test', $number), range(1, 6)))
            ->count());
        $this->assertSame(6, Order::query()->where('order_code', 'like', 'PO-DEMO-%')->count());
    }

    private function createOrder(array $attributes = []): Order
    {
        $period = PreorderPeriod::create([
            'name' => 'Test Art Market',
            'slug' => 'test-art-market',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'is_published' => true,
        ]);
        $customer = Customer::create([
            'full_name' => 'Buyer Test',
            'email' => 'buyer@example.test',
            'whatsapp' => '081234567890',
        ]);
        $product = Product::create([
            'preorder_period_id' => $period->id,
            'name' => 'Test Product',
            'slug' => 'test-product',
            'category' => 'Test',
            'description' => 'Test item',
            'base_price' => 15000,
            'is_active' => true,
        ]);
        $order = Order::create(array_merge([
            'preorder_period_id' => $period->id,
            'customer_id' => $customer->id,
            'order_code' => 'PO-'.Str::upper(Str::random(12)),
            'payment_token' => Str::random(64),
            'recipient_name' => 'Buyer Test',
            'recipient_whatsapp' => '081234567890',
            'subtotal' => 15000,
            'total' => 15000,
            'initial_payment' => 15000,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ], $attributes));
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name_snapshot' => 'Test Product',
            'unit_price' => 15000,
            'quantity' => 1,
            'subtotal' => 15000,
        ]);

        return $order;
    }

    private function checkoutRecords(): array
    {
        $period = PreorderPeriod::create([
            'name' => 'Test Art Market',
            'slug' => 'test-art-market',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'is_published' => true,
        ]);
        $product = Product::create([
            'preorder_period_id' => $period->id,
            'name' => 'Test Product',
            'slug' => 'test-product',
            'category' => 'Test',
            'description' => 'Test item',
            'base_price' => 15000,
            'is_active' => true,
        ]);

        return [$period, $product];
    }

    private function cartFor(Product $product, int $quantity = 1): array
    {
        return [
            $product->id.':none' => [
                'product_id' => $product->id,
                'variant_id' => null,
                'quantity' => $quantity,
            ],
        ];
    }
}
