<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PreorderPeriod;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ResetDemoOrdersSeeder extends Seeder
{
    public function run(): void
    {
        $period = PreorderPeriod::query()
            ->where('slug', 'october-art-market')
            ->first() ?? PreorderPeriod::query()->first();

        if (! $period) {
            throw new RuntimeException('Seed a preorder period before resetting demo orders.');
        }

        $products = Product::query()
            ->where('preorder_period_id', $period->id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($products->isEmpty()) {
            throw new RuntimeException('Seed at least one active product before resetting demo orders.');
        }

        $paymentProofs = Order::query()->whereNotNull('payment_proof')->pluck('payment_proof');

        foreach ($paymentProofs as $paymentProof) {
            if (Storage::disk('local')->exists($paymentProof) && ! Storage::disk('local')->delete($paymentProof)) {
                throw new RuntimeException('A payment proof could not be deleted while resetting demo orders.');
            }
        }

        DB::transaction(function () use ($period, $products): void {
            Order::query()->delete();
            Customer::query()->delete();

            for ($number = 1; $number <= 6; $number++) {
                $customer = Customer::create([
                    'full_name' => sprintf('Demo Buyer %02d', $number),
                    'email' => sprintf('buyer%02d@example.test', $number),
                    'whatsapp' => sprintf('0812345678%02d', $number),
                ]);

                $product = $products[($number - 1) % $products->count()];
                $quantity = (($number - 1) % 3) + 1;
                $total = $product->base_price * $quantity;
                $order = Order::create([
                    'preorder_period_id' => $period->id,
                    'customer_id' => $customer->id,
                    'order_code' => sprintf('PO-DEMO-%04d', $number),
                    'payment_token' => Str::random(64),
                    'recipient_name' => $customer->full_name,
                    'recipient_whatsapp' => $customer->whatsapp,
                    'subtotal' => $total,
                    'total' => $total,
                    'initial_payment' => $total,
                    'payment_status' => 'pending',
                    'order_status' => ['pending', 'confirmed', 'on_process', 'shipping', 'delivered', 'completed'][$number - 1],
                ]);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'category_snapshot' => $product->category,
                    'unit_price' => $product->base_price,
                    'quantity' => $quantity,
                    'subtotal' => $total,
                ]);
            }
        });
    }
}
