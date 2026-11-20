<?php

namespace App\Support;

final class NomorHp
{
    /**
     * Ubah ke bentuk baku (diawali 0) atau null bila format tidak sah.
     *
     * Aturan: spasi dan tanda minus diabaikan, awalan +62 atau 62 diganti 0,
     * lalu hanya boleh angka sepanjang 10 sampai 15 digit (huruf ditolak).
     */
    public static function normalisasi(?string $nilai): ?string
    {
        $nomor = preg_replace('/[\s\-]/', '', trim((string) $nilai)) ?? '';

        if (str_starts_with($nomor, '+62')) {
            $nomor = '0' . substr($nomor, 3);
        } elseif (str_starts_with($nomor, '62')) {
            $nomor = '0' . substr($nomor, 2);
        }

        return preg_match('/^[0-9]{10,15}$/', $nomor) === 1 ? $nomor : null;
    }
}