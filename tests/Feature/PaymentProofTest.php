<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\PreorderPeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentProofTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_upload_a_receipt_and_admin_can_review_and_verify_it(): void
    {
        Storage::fake('local');
        $order = $this->createOrder();
        $admin = User::factory()->create();
        $paymentUrl = route('public.po.payment', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]);

        $this->get($paymentUrl)
            ->assertOk()
            ->assertSee('images/qris.jpeg')
            ->assertSee('Nominal pembayaran (sesuai total pesanan):')
            ->assertSee('Rp 50.000')
            ->assertDontSee('Rp 20.000')
            ->assertSee('payment_proof');

        $this->withSession([
            'po_cart' => [
                '1:none' => ['product_id' => 1, 'variant_id' => null, 'quantity' => 2],
            ],
        ])->post(route('public.po.payment.proof', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]), [
            'payment_proof' => UploadedFile::fake()->image('transfer.png'),
        ])
            ->assertRedirect($paymentUrl)
            ->assertSessionHas('success', 'Bukti transfer berhasil dikirim dan menunggu konfirmasi admin.')
            ->assertSessionHas('po_cart', []);

        $this->get($paymentUrl)
            ->assertOk()
            ->assertSee('Bukti pembayaran berhasil dikirim')
            ->assertSee('menunggu konfirmasi admin')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('aria-label="0 item"', false)
            ->assertDontSee('id="payment_proof"', false);

        $order->refresh();
        $this->assertSame('pending', $order->payment_status);
        $this->assertNotNull($order->payment_proof);
        Storage::disk('local')->assertExists($order->payment_proof);

        $this->actingAs($admin)
            ->get(route('admin.orders.payment-proof', $order))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'payment_status' => 'verified',
                'order_status' => 'confirmed',
            ])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame('verified', $order->fresh()->payment_status);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_buyer_cannot_upload_a_non_image_as_payment_proof(): void
    {
        Storage::fake('local');
        $order = $this->createOrder();

        $this->from(route('public.po.payment', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]))
            ->post(route('public.po.payment.proof', [
                'slug' => $order->preorderPeriod->slug,
                'order' => $order->payment_token,
            ]), [
                'payment_proof' => UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'),
            ])
            ->assertSessionHasErrors('payment_proof');

        $this->assertNull($order->fresh()->payment_proof);
    }

    public function test_buyer_can_cancel_an_unpaid_order_from_the_payment_page(): void
    {
        $order = $this->createOrder();
        $paymentUrl = route('public.po.payment', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]);
        $cancelUrl = route('public.po.payment.cancel', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]);

        $this->get($paymentUrl)
            ->assertOk()
            ->assertSee('Batalkan Pesanan')
            ->assertSee('Dana belum cukup? Batalkan pesanan sebelum mengirim bukti pembayaran.')
            ->assertSee('action="'.$cancelUrl.'"', false);

        $this->post($cancelUrl)
            ->assertRedirect($paymentUrl)
            ->assertSessionHas('success', 'Pesanan berhasil dibatalkan.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'cancelled',
        ]);

        $this->get($paymentUrl)
            ->assertOk()
            ->assertSee('Pesanan telah dibatalkan')
            ->assertDontSee('payment_proof')
            ->assertDontSee('Batalkan Pesanan');
    }

    public function test_buyer_cannot_cancel_an_order_after_sending_payment_proof(): void
    {
        $order = $this->createOrder(['payment_proof' => 'payment-proofs/transfer.jpg']);

        $this->post(route('public.po.payment.cancel', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]))
            ->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_proof' => 'payment-proofs/transfer.jpg',
            'order_status' => 'pending',
        ]);
    }

    public function test_buyer_cannot_cancel_an_order_after_it_has_been_processed(): void
    {
        $order = $this->createOrder(['order_status' => 'confirmed']);

        $this->post(route('public.po.payment.cancel', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]))
            ->assertForbidden();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'confirmed',
        ]);
    }

    public function test_buyer_cannot_cancel_an_order_through_another_preorder_period(): void
    {
        $order = $this->createOrder();
        $otherPeriod = PreorderPeriod::create([
            'name' => 'Other Art Market',
            'slug' => 'other-art-market',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'is_published' => true,
        ]);

        $this->post(route('public.po.payment.cancel', [
            'slug' => $otherPeriod->slug,
            'order' => $order->payment_token,
        ]))
            ->assertNotFound();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'pending',
        ]);
    }

    public function test_buyer_cannot_upload_payment_proof_for_a_cancelled_order(): void
    {
        Storage::fake('local');
        $order = $this->createOrder(['order_status' => 'cancelled']);

        $this->post(route('public.po.payment.proof', [
            'slug' => $order->preorderPeriod->slug,
            'order' => $order->payment_token,
        ]), [
            'payment_proof' => UploadedFile::fake()->image('transfer.png'),
        ])
            ->assertForbidden();

        $this->assertNull($order->fresh()->payment_proof);
    }

    public function test_admin_cannot_verify_an_order_without_a_payment_proof(): void
    {
        $order = $this->createOrder();
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'payment_status' => 'verified',
                'order_status' => 'confirmed',
            ])
            ->assertSessionHasErrors('payment_status');

        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_payment_proof_is_not_available_to_unauthenticated_visitors(): void
    {
        $order = $this->createOrder();

        $this->get(route('admin.orders.payment-proof', $order))
            ->assertRedirect(route('admin.login'));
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

        return Order::create(array_merge([
            'preorder_period_id' => $period->id,
            'customer_id' => $customer->id,
            'order_code' => 'PO-TEST-0001',
            'payment_token' => Str::random(64),
            'subtotal' => 50000,
            'total' => 50000,
            'initial_payment' => 20000,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ], $attributes));
    }
}
