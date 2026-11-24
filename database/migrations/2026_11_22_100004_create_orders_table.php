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
            $table->string('invoice_no')->unique();

            $table->foreignId('game_id')->constrained();
            $table->foreignId('product_id')->constrained();
            // Snapshot supaya riwayat tidak berubah jika produk diedit
            $table->string('game_name');
            $table->string('product_name');
            $table->string('sku');

            // Data akun game tujuan
            $table->string('account_id');
            $table->string('zone_id')->nullable();
            $table->string('customer_no'); // gabungan yang dikirim ke supplier

            $table->string('contact_whatsapp');
            $table->string('contact_email')->nullable();

            $table->unsignedBigInteger('cost_price');
            $table->unsignedBigInteger('total');

            // pending_payment | paid | processing | success | failed | expired | cancelled | refunded
            $table->string('status')->default('pending_payment')->index();

            // Pembayaran (Midtrans)
            $table->string('payment_type')->nullable();
            $table->string('snap_token')->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            // Supplier (Digiflazz)
            $table->string('supplier_ref_id')->nullable()->index();
            $table->unsignedTinyInteger('supplier_attempts')->default(0);
            $table->string('supplier_status')->nullable();
            $table->string('supplier_rc')->nullable();
            $table->text('supplier_message')->nullable();
            $table->string('supplier_sn')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->boolean('needs_refund')->default(false);
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
