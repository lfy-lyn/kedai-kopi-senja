<?php

use App\Services\LaporanService;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public string $periode = 'bulan_ini';
    public string $tanggalMulai = '';
    public string $tanggalAkhir = '';

    // Dicek di SETIAP request (halaman dibuka maupun aksi Livewire), bukan hanya lewat middleware route.
    public function boot(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'manager', 403, 'Laporan hanya untuk Manajer.');
    }

    // Nilai periode datang dari browser, jadi dibatasi ke daftar yang dikenal
    public function updatedPeriode(): void
    {
        if (!array_key_exists($this->periode, LaporanService::PERIODE)) {
            $this->periode = 'bulan_ini';
        }
    }

    // Rentang waktu aktif + pesan galat bila rentang kustom tidak valid
    #[Computed]
    public function rentang(): array
    {
        $rentang = LaporanService::rentang($this->periode, $this->tanggalMulai, $this->tanggalAkhir);

        $galat = null;

        if ($rentang === null && $this->periode === 'kustom') {
            $galat = $this->tanggalMulai === '' || $this->tanggalAkhir === '' ? 'Isi tanggal awal dan tanggal akhir.' : 'Tanggal tidak valid, atau tanggal awal lebih besar dari tanggal akhir.';
        } elseif ($rentang === null) {
            $galat = 'Periode tidak dikenal.';
        }

        return ['nilai' => $rentang, 'galat' => $galat];
    }

    #[Computed]
    public function penjualan()
    {
        if ($this->rentang['nilai'] === null) {
            return collect();
        }

        return app(LaporanService::class)->penjualanPerMenu(...$this->rentang['nilai']);
    }

    #[Computed]
    public function bahanMenipis()
    {
        return app(LaporanService::class)->bahanMenipis();
    }

    #[Computed]
    public function margin()
    {
        return app(LaporanService::class)->marginPerMenu();
    }
};
?>

<div class="mx-auto max-w-7xl space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Laporan</h1>
        <p class="mt-1 text-sm text-gray-500">Penjualan per menu, bahan menipis, dan margin per menu.</p>
    </div>

    {{-- ===== 1. Penjualan per menu per periode ===== --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 p-5">
            <h2 class="text-lg font-semibold text-gray-900">Penjualan per Menu</h2>
            <p class="mt-1 text-sm text-gray-500">
                Hanya pesanan berstatus Selesai. Nilai memakai harga saat pesanan dibuat, bukan harga menu terbaru.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-4">
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-600">Periode</label>
                    <select wire:model.live="periode"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                        @foreach (\App\Services\LaporanService::PERIODE as $kunci => $label)
                            <option value="{{ $kunci }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($periode === 'kustom')
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-600">Dari Tanggal</label>
                        <input type="date" wire:model.live="tanggalMulai"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-600">Sampai Tanggal</label>
                        <input type="date" wire:model.live="tanggalAkhir"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                    </div>
                @endif
            </div>

            @if ($this->rentang['galat'])
                <p class="mt-3 text-sm text-rose-600">{{ $this->rentang['galat'] }}</p>
            @elseif ($this->rentang['nilai'])
                <p class="mt-3 text-xs text-gray-500">
                    Periode:
                    {{ \Illuminate\Support\Carbon::instance($this->rentang['nilai'][0])->locale('id')->translatedFormat('d F Y') }}
                    s.d.
                    {{ \Illuminate\Support\Carbon::instance($this->rentang['nilai'][1])->locale('id')->translatedFormat('d F Y') }}
                </p>
            @endif
        </div>

        <div wire:loading.class="opacity-50" class="overflow-x-auto transition-opacity">
            <table class="w-full text-left text-sm text-gray-700">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-5 py-3.5">Menu</th>
                        <th class="px-5 py-3.5 text-right">Jumlah Terjual</th>
                        <th class="px-5 py-3.5 text-right">Total Penjualan</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    @forelse ($this->penjualan as $baris)
                        <tr wire:key="jual-{{ $baris->menu_id }}" class="bg-white hover:bg-gray-50">
                            <td class="px-5 py-3.5 font-medium text-gray-900">
                                {{ $baris->nama_menu }}
                                @if ($baris->ukuran === 'large')
                                    <span class="text-xs text-gray-500">(Large)</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">{{ number_format((int) $baris->terjual, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-gray-900">
                                Rp{{ number_format((float) $baris->total_penjualan, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-5 py-12 text-center text-gray-500">
                                Belum ada penjualan (pesanan Selesai) pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                @if ($this->penjualan->isNotEmpty())
                    <tfoot class="border-t border-gray-200 bg-gray-50 font-semibold text-gray-900">
                        <tr>
                            <td class="px-5 py-3.5">Total</td>
                            <td class="px-5 py-3.5 text-right">
                                {{ number_format($this->penjualan->sum(fn($b) => (int) $b->terjual), 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                Rp{{ number_format($this->penjualan->sum(fn($b) => (float) $b->total_penjualan), 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- ===== 2. Bahan menipis ===== --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 p-5">
            <h2 class="text-lg font-semibold text-gray-900">Bahan Menipis</h2>
            <p class="mt-1 text-sm text-gray-500">
                Stok saat ini lebih kecil atau sama dengan batas minimum. Mengikuti stok aktual, tidak bergantung
                periode.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-700">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-5 py-3.5">Bahan</th>
                        <th class="px-5 py-3.5 text-right">Stok Saat Ini</th>
                        <th class="px-5 py-3.5 text-right">Batas Minimum</th>
                        <th class="px-5 py-3.5">Satuan</th>
                        <th class="px-5 py-3.5">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    @forelse ($this->bahanMenipis as $bahan)
                        <tr wire:key="menipis-{{ $bahan->id }}" class="bg-white hover:bg-gray-50">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-gray-900">{{ $bahan->nama_bahan }}</p>
                                <p class="text-xs text-gray-500">{{ $bahan->kode_bahan }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-gray-900">
                                {{ number_format((float) $bahan->stok, 2, ',', '.') }}</td>
                            <td class="px-5 py-3.5 text-right">
                                {{ number_format((float) $bahan->batas_minimum, 2, ',', '.') }}</td>
                            <td class="px-5 py-3.5">{{ $bahan->satuan_dasar }}</td>
                            <td class="px-5 py-3.5">
                                @if ((float) $bahan->stok <= 0)
                                    <span
                                        class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700">Habis</span>
                                @else
                                    <span
                                        class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">Menipis</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-gray-500">
                                Tidak ada bahan yang menipis. Semua stok di atas batas minimum.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===== 3. Margin per menu ===== --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 p-5">
            <h2 class="text-lg font-semibold text-gray-900">Margin per Menu</h2>
            <p class="mt-1 text-sm text-gray-500">
                HPP = jumlah (takaran resep &times; harga bahan per satuan dasar). Margin = harga jual &minus; HPP.
                Memakai harga bahan terakhir yang tersimpan.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-700">
                <thead class="border-b border-gray-200 bg-gray-50 text-xs uppercase text-gray-600">
                    <tr>
                        <th class="px-5 py-3.5">Menu</th>
                        <th class="px-5 py-3.5 text-right">Harga Jual</th>
                        <th class="px-5 py-3.5 text-right">HPP</th>
                        <th class="px-5 py-3.5 text-right">Margin</th>
                        <th class="px-5 py-3.5 text-right">Margin %</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    @forelse ($this->margin as $baris)
                        <tr wire:key="margin-{{ $baris['menu']->id }}" class="bg-white hover:bg-gray-50">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-gray-900">
                                    {{ $baris['menu']->nama_menu }}
                                    @if ($baris['menu']->ukuran === 'large')
                                        <span class="text-xs text-gray-500">(Large)</span>
                                    @endif
                                </p>
                                @if ($baris['catatan'])
                                    <p class="text-xs text-amber-700">{{ $baris['catatan'] }}</p>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 text-right">Rp{{ number_format($baris['harga_jual'], 0, ',', '.') }}
                            </td>

                            @if ($baris['hpp'] === null)
                                <td class="px-5 py-3.5 text-right text-gray-400">-</td>
                                <td class="px-5 py-3.5 text-right text-gray-400">-</td>
                                <td class="px-5 py-3.5 text-right text-gray-400">-</td>
                            @else
                                <td class="px-5 py-3.5 text-right">Rp{{ number_format($baris['hpp'], 0, ',', '.') }}
                                </td>
                                <td @class([
                                    'px-5 py-3.5 text-right font-semibold',
                                    'text-emerald-700' => $baris['margin'] >= 0,
                                    'text-rose-600' => $baris['margin'] < 0,
                                ])>Rp{{ number_format($baris['margin'], 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right text-gray-600">
                                    {{ $baris['persen'] === null ? '-' : number_format($baris['persen'], 1, ',', '.') . '%' }}
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-gray-500">Belum ada menu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
