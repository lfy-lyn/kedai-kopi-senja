<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $fillable = [
        'user_id',
        'nomor_meja',
        'status',
        'metode_pembayaran',
        'subtotal',
        'diskon',
        'servis_charge',
        'pajak',
        'total_harga',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function detailPesanans()
    {
        return $this->hasMany(DetailPesanan::class);
    }

        public function pemakaianBahans()
    {
        return $this->hasMany(PemakaianBahan::class);
    }
}
