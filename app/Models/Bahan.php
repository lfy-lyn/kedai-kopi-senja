<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bahan extends Model
{
    protected $fillable = [
        'nama_bahan',
        'kode_bahan',
        'satuan_dasar',
        'stok',
        'batas_minimum',
        'harga_bahan',
        'tggl_update_harga',
        'harga_disinkronkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'harga_disinkronkan_pada' => 'immutable_datetime',
        ];
    }

    public function pemakaianBahans()
    {
        return $this->hasMany(PemakaianBahan::class);
    }

    public function reseps()
    {
        return $this->hasMany(Resep::class);
    }

    public function transaksiStoks()
    {
        return $this->hasMany(TransaksiStok::class);
    }
}