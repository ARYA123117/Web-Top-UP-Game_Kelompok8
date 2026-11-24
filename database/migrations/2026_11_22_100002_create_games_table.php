<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('publisher')->nullable();
            $table->string('category')->default('mobile'); // mobile | pc | voucher
            // Nama brand di daftar harga Digiflazz (untuk sinkron produk)
            $table->string('supplier_brand')->nullable();
            $table->string('image_url')->nullable();
            $table->string('color_from', 9)->default('#7c3aed');
            $table->string('color_to', 9)->default('#06b6d4');

            // Form input akun pada halaman top up
            $table->string('id_label')->default('User ID');
            $table->string('zone_label')->nullable();   // null = game tidak butuh Zone/Server
            $table->json('zone_options')->nullable();   // null = input bebas, isi = dropdown {value: label}
            $table->string('customer_no_format')->default('{id}{zone}');

            $table->text('description')->nullable();
            $table->text('instruction')->nullable();    // cara menemukan ID akun

            $table->boolean('is_active')->default(true);
            $table->boolean('is_popular')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
