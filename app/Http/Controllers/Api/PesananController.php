<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StrukPesananResource;
use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    /** Riwayat pesanan milik pelanggan yang login saja. */
    public function index(Request $request): JsonResponse
    {
        $pesanans = Pesanan::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(20)
            ->through(fn (Pesanan $p) => [
                'id' => $p->id,
                'nomor_meja' => (int) $p->nomor_meja,
                'status' => $p->status,
                'metode_pembayaran' => $p->metode_pembayaran,
                'total' => (int) round((float) $p->total_harga),
                'dibuat_pada' => $p->created_at?->toIso8601String(),
            ]);

        return response()->json($pesanans);
    }

    /**
     * Buat pesanan. Semua aturan (stok, menu nonaktif atau tanpa resep, meja 1-10,
     * satu pesanan Baru per pelanggan, service dan pajak) ada di PesananService
     * dan sama persis dengan pesanan dari Kasir. Pelanggaran dijawab 422 JSON.
     */
    public function store(Request $request, PesananService $service): JsonResponse
    {
        $data = $request->validate([
            'nomor_meja' => ['required', 'integer', 'between:1,10'],
            'metode_pembayaran' => ['required', 'in:tunai,qris'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'min:1'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        // Bentuk yang dipakai service: [menu_id => jumlah]. Menu yang sama dijumlahkan.
        $item = [];
        foreach ($data['items'] as $baris) {
            $item[$baris['menu_id']] = ($item[$baris['menu_id']] ?? 0) + $baris['jumlah'];
        }

        $pesanan = $service->buat(
            $request->user(),
            $item,
            (int) $data['nomor_meja'],
            $data['metode_pembayaran'],
        );

        $pesanan->load('detailPesanans.menu:id,nama_menu,ukuran');

        return (new StrukPesananResource($pesanan))->response()->setStatusCode(201);
    }

    /** Status dan struk. Pesanan milik orang lain dijawab 404. */
    public function show(Request $request, int $id): StrukPesananResource
    {
        $pesanan = Pesanan::with('detailPesanans.menu:id,nama_menu,ukuran')
            ->where('user_id', $request->user()->id)
            ->find($id);

        abort_if($pesanan === null, 404, 'Pesanan tidak ditemukan.');

        return new StrukPesananResource($pesanan);
    }
}