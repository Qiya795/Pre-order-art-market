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
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('category_snapshot')->nullable();
        });

        DB::table('order_items')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->select('order_items.id', 'products.category')
            ->orderBy('order_items.id')
            ->chunkById(500, function ($items): void {
                foreach ($items as $item) {
                    DB::table('order_items')
                        ->where('id', $item->id)
                        ->update(['category_snapshot' => $item->category]);
                }
            }, 'order_items.id', 'id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('category_snapshot');
        });
    }
};
