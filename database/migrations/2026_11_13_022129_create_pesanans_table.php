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
        Schema::create('pesanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->integer('nomor_meja')->nullable();
            $table->enum('status', ['baru', 'diproses', 'selesai', 'batal'])->default('baru');
            $table->enum('metode_pembayaran', ['tunai', 'qris']);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('diskon', 10, 2)->default(0);
            $table->decimal('servis_charge', 10, 2);
            $table->decimal('pajak', 10, 2);
            $table->decimal('total_harga', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesanans');
    }
};
