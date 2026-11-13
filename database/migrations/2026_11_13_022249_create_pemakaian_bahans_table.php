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
        Schema::create('pemakaian_bahans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_id')->constrained('bahans')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('pesanan_id')->constrained('pesanans')->cascadeOnDelete()->cascadeOnUpdate();
            $table->decimal('jumlah_pemakaian', 10, 2);
            $table->string('satuan_dasar');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemakaian_bahans');
    }
};
