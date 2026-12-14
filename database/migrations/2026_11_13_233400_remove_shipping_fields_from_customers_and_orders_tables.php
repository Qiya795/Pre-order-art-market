<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'additional_fee',
                'recipient_address',
                'recipient_city',
                'recipient_province',
                'recipient_postal_code',
                'recipient_notes',
                'shipping_courier',
                'tracking_number',
                'tracking_url',
            ]);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['address', 'city', 'province', 'postal_code', 'notes']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('additional_fee')->default(0);
            $table->text('recipient_address')->nullable();
            $table->string('recipient_city')->nullable();
            $table->string('recipient_province')->nullable();
            $table->string('recipient_postal_code', 20)->nullable();
            $table->text('recipient_notes')->nullable();
            $table->string('shipping_courier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->text('tracking_url')->nullable();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code')->nullable();
            $table->text('notes')->nullable();
        });
    }
};
