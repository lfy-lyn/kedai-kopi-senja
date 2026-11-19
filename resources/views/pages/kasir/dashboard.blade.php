<?php

use App\Models\Pesanan;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {

    // Ringkasan hari ini. Pesanan batal tidak dihitung sebagai penjualan.
    #[Computed]
    public function statistik()
    {
        $hariIni = fn (string $status) => Pesanan::where('created_at', '>=', now()->startOfDay())->where('status', $status);

        return [
            'baru' => $hariIni('baru')->count(),
            'diproses' => $hariIni('diproses')->count(),
            'selesai' => $hariIni('selesai')->count(),
            'batal' => $hariIni('batal')->count(),
            'omzet' => (float) Pesanan::where('created_at', '>=', now()->startOfDay())
                ->where('status', '!=', 'batal')
                ->sum('total_harga'),
        ];
    }

    // Antrian yang masih perlu dikerjakan
    #[Computed]
    public function antrian()
    {
        return Pesanan::query()
            ->with('detailPesanans.menu:id,nama_menu')
            ->whereIn('status', ['baru', 'diproses'])
            ->oldest('id')
            ->limit(6)
            ->get();
    }
};
?>

<div wire:poll.20s class="mx-auto max-w-7xl space-y-6">

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Halo, {{ auth()->user()->name }}!</h1>
            <p class="mt-1 text-sm text-gray-500">Ringkasan pesanan hari ini, {{ now()->translatedFormat('d F Y') }}.</p>
        </div>

        <a href="{{ route('kasir-buat-pesanan') }}" wire:navigate
            class="inline-flex items-center justify-center rounded-lg bg-amber-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-amber-800">
            + Buat Pesanan
        </a>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Baru</p>
            <p class="mt-2 text-2xl font-bold text-sky-600">{{ $this->statistik['baru'] }}</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Diproses</p>
            <p class="mt-2 text-2xl font-bold text-amber-700">{{ $this->statistik['diproses'] }}</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Selesai</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $this->statistik['selesai'] }}</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Dibatalkan</p>
            <p class="mt-2 text-2xl font-bold text-gray-500">{{ $this->statistik['batal'] }}</p>
        </div>

        <div class="col-span-2 rounded-xl border border-gray-200 bg-white p-4 lg:col-span-1">
            <p class="text-sm text-gray-500">Total Penjualan</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">
                Rp{{ number_format($this->statistik['omzet'], 0, ',', '.') }}
            </p>
        </div>
    </div>

    {{-- Antrian --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
            <div>
                <h2 class="font-semibold text-gray-900">Antrian Pesanan</h2>
                <p class="mt-1 text-xs text-gray-500">Pesanan Baru dan Diproses, terlama di atas.</p>
            </div>

            <a href="{{ route('kasir-pesanan', 'baru') }}" wire:navigate
                class="text-xs font-medium text-amber-700 hover:underline">Lihat semua</a>
        </div>

        <div class="divide-y divide-gray-100">
            @forelse ($this->antrian as $pesanan)
                <a wire:key="antrian-{{ $pesanan->id }}" href="{{ route('kasir-pesanan', $pesanan->status) }}" wire:navigate
                    class="flex items-center justify-between gap-4 px-5 py-3.5 hover:bg-gray-50">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-gray-900">
                            ORD-{{ str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) }} &middot; Meja {{ $pesanan->nomor_meja }}
                        </p>
                        <p class="truncate text-xs text-gray-500">
                            {{ $pesanan->detailPesanans->map(fn ($d) => $d->menu->nama_menu . ' x' . $d->jumlah_porsi)->join(', ') }}
                        </p>
                    </div>

                    <span @class([
                        'shrink-0 px-2.5 py-1 rounded-full text-xs font-medium border',
                        'bg-sky-50 text-sky-700 border-sky-200' => $pesanan->status === 'baru',
                        'bg-amber-50 text-amber-800 border-amber-200' => $pesanan->status === 'diproses',
                    ])>
                        {{ ucfirst($pesanan->status) }}
                    </span>
                </a>
            @empty
                <p class="px-5 py-12 text-center text-sm text-gray-500">Tidak ada antrian. Semua pesanan sudah selesai.</p>
            @endforelse
        </div>
    </div>
</div>