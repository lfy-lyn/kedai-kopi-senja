<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'kategori_id',
        'nama_menu',
        'ukuran',
        'harga_jual',
        'is_aktif',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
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
