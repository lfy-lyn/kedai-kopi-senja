<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiStok extends Model
{
    protected $fillable = [
        'bahan_id',
        'user_id',
        'jenis_transaksi',
        'arah_transaksi',
        'jumlah_transaksi',
        'alasan',
        'tanggal_transaksi',
    ];

    public function bahan()
    {
        return $this->belongsTo(Bahan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
