<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Struk: angka diambil dari snapshot saat pesanan dibuat, bukan dihitung ulang dari menu. */
class StrukPesananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_meja' => (int) $this->nomor_meja,
            'status' => $this->status,
            'metode_pembayaran' => $this->metode_pembayaran,
            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'item' => $this->detailPesanans->map(fn ($d) => [
                'menu' => $d->menu?->nama_menu,
                'ukuran' => $d->menu?->ukuran,
                'jumlah' => (int) $d->jumlah_porsi,
                'harga' => self::rupiah($d->harga),
                'subtotal' => self::rupiah((float) $d->harga * (int) $d->jumlah_porsi),
            ])->values(),
            'subtotal' => self::rupiah($this->subtotal),
            'service_charge' => self::rupiah($this->servis_charge),
            'pajak' => self::rupiah($this->pajak),
            'total' => self::rupiah($this->total_harga),
        ];
    }

    private static function rupiah(mixed $nilai): int
    {
        return (int) round((float) $nilai);
    }
}