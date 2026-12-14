<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_token', 64)->nullable()->unique();
        });

        foreach (DB::table('orders')->whereNull('payment_token')->orderBy('id')->cursor() as $order) {
            DB::table('orders')
                ->where('id', $order->id)
                ->update(['payment_token' => Str::random(64)]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['payment_token']);
            $table->dropColumn('payment_token');
        });
    }
};
