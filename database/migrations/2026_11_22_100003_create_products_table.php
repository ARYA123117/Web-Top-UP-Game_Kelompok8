<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->unique();                      // buyer_sku_code Digiflazz
            $table->unsignedBigInteger('cost_price')->default(0); // harga modal
            $table->unsignedBigInteger('price')->default(0);      // harga jual
            $table->boolean('price_locked')->default(false);      // true = harga jual tidak ditimpa saat sinkron
            $table->boolean('is_active')->default(true);          // saklar dari admin
            $table->boolean('supplier_available')->default(true); // status dari supplier
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['game_id', 'is_active', 'supplier_available']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
