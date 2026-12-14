<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('preorder_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('order_code')->unique();
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('additional_fee')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('initial_payment')->default(0);
            $table->string('payment_status')->default('pending');
            $table->string('order_status')->default('pending');
            $table->string('payment_proof')->nullable();
            $table->string('payment_instructions')->nullable();
            $table->string('shopee_link')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
