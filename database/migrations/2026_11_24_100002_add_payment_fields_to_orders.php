<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('pay_ref')->nullable()->index();   // order_id yang dipakai di Midtrans (tampilan custom)
            $table->string('pay_method')->nullable();
            $table->text('pay_data')->nullable();              // JSON: nomor VA / QR
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['pay_ref', 'pay_method', 'pay_data']);
        });
    }
};
