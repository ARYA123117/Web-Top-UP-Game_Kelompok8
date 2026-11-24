<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            // Kode game di KokinPay (lihat halaman "Kode Game" mereka). Kosong = cek nickname tidak dipakai.
            $table->string('nick_code')->nullable()->after('supplier_brand');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('nickname')->nullable()->after('zone_id');
        });
    }

    public function down(): void
    {
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn('nick_code'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('nickname'));
    }
};
