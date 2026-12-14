<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('recipient_name')->nullable();
            $table->string('recipient_whatsapp', 30)->nullable();
            $table->text('recipient_address')->nullable();
            $table->string('recipient_city')->nullable();
            $table->string('recipient_province')->nullable();
            $table->string('recipient_postal_code', 20)->nullable();
            $table->text('recipient_notes')->nullable();
            $table->string('tracking_number')->nullable();
        });

        DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->select([
                'orders.id as order_id',
                'customers.full_name',
                'customers.whatsapp',
                'customers.address',
                'customers.city',
                'customers.province',
                'customers.postal_code',
                'customers.notes',
            ])
            ->orderBy('orders.id')
            ->chunkById(500, function ($orders): void {
                foreach ($orders as $order) {
                    DB::table('orders')->where('id', $order->order_id)->update([
                        'recipient_name' => $order->full_name,
                        'recipient_whatsapp' => $order->whatsapp,
                        'recipient_address' => $order->address,
                        'recipient_city' => $order->city,
                        'recipient_province' => $order->province,
                        'recipient_postal_code' => $order->postal_code,
                        'recipient_notes' => $order->notes,
                    ]);
                }
            }, 'orders.id', 'order_id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'recipient_name',
                'recipient_whatsapp',
                'recipient_address',
                'recipient_city',
                'recipient_province',
                'recipient_postal_code',
                'recipient_notes',
                'tracking_number',
            ]);
        });
    }
};
