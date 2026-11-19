<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemakaianBahan extends Model
{
    protected $fillable = [
        'pesanan_id',
        'bahan_id',
        'jumlah_pemakaian',
        'satuan_dasar',
    ];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function bahan()
    {
        return $this->belongsTo(Bahan::class);
    }
}