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
        Schema::create('bahans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_bahan')->unique();
            $table->string('nama_bahan')->unique();
            $table->enum('satuan_dasar', ['g', 'ml', 'pcs'])->default('g');
            $table->decimal('stok', 10, 2);
            $table->decimal('batas_minimum', 10, 2)->default(0);
            $table->decimal('harga_bahan', 10, 2)->nullable();
            $table->date('tggl_update_harga')->default(now());
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bahans');
    }
};
