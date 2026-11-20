<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\PesananService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    /** Daftar menu untuk dipesan. Tanpa resep, HPP, dan margin. */
    public function index(Request $request): JsonResponse
    {
        $kategoriId = $request->integer('kategori_id');
        $kata = $request->string('q')->trim()->toString();

        $menus = Menu::query()
            ->select('id', 'kategori_id', 'nama_menu', 'ukuran', 'harga_jual', 'is_aktif')
            ->with(['kategori:id,nama_kategori', 'reseps:id,menu_id,bahan_id,takaran', 'reseps.bahan:id,stok'])
            ->when($kategoriId > 0, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->when($kata !== '', fn ($q) => $q->where('nama_menu', 'like', '%' . $kata . '%'))
            ->orderBy('nama_menu')
            ->orderBy('ukuran')
            ->get()
            ->map(function (Menu $menu) {
                // tersedia | habis | nonaktif | tanpa_resep
                $status = PesananService::statusMenu($menu);

                return [
                    'id' => $menu->id,
                    'nama' => $menu->nama_menu,
                    'ukuran' => $menu->ukuran,
                    'kategori' => $menu->kategori?->nama_kategori,
                    'harga' => (int) round((float) $menu->harga_jual),
                    'status' => $status,
                    'bisa_dipesan' => $status === 'tersedia',
                ];
            });

        return response()->json(['data' => $menus]);
    }
}