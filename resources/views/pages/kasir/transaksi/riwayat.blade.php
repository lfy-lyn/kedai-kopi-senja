<?php

use App\Models\Pesanan;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $filterStatus = 'semua';
    public string $tanggalMulai = '';
    public string $tanggalSelesai = '';

    // ID struk hanya boleh diubah dari server (lihatStruk), bukan dari browser
    #[Locked]
    public ?int $strukId = null;

    #[Computed]
    public function struk()
    {
        if (! $this->strukId) {
            return null;
        }

        return Pesanan::with(['detailPesanans.menu', 'user:id,name,role,no_hp'])->find($this->strukId);
    }

    public function lihatStruk(int $id): void
    {
        $this->strukId = $id;
    }

    public function tutupStruk(): void
    {
        $this->strukId = null;
    }

    // Setiap filter berubah, kembali ke halaman 1
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingTanggalMulai(): void
    {
        $this->resetPage();
    }

    public function updatingTanggalSelesai(): void
    {
        $this->resetPage();
    }

    public function resetFilter(): void
    {
        $this->reset(['search', 'filterStatus', 'tanggalMulai', 'tanggalSelesai']);
        $this->resetPage();
    }

    #[Computed]
    public function pesanans()
    {
        return Pesanan::query()
            ->with(['user:id,name,role'])
            ->withCount('detailPesanans')
            ->when($this->search, function ($query) {
                // Cari berdasarkan nomor pesanan (ORD-00012 atau 12) atau nomor meja
                $angka = (int) preg_replace('/\D/', '', $this->search);

                $query->where(function ($q) use ($angka) {
                    $q->where('id', $angka)->orWhere('nomor_meja', $angka);
                });
            })
            ->when($this->filterStatus !== 'semua', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->tanggalMulai, fn ($q) => $q->whereDate('created_at', '>=', $this->tanggalMulai))
            ->when($this->tanggalSelesai, fn ($q) => $q->whereDate('created_at', '<=', $this->tanggalSelesai))
            ->latest('id')
            ->paginate(10);
    }
};
?>

<div class="mx-auto max-w-7xl space-y-5">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Riwayat Pesanan</h1>
        <p class="mt-1 text-sm text-gray-500">Seluruh pesanan, termasuk yang dibatalkan.</p>
    </div>

    {{-- Filter --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
            <div class="md:col-span-2">
                <label class="mb-1.5 block text-xs font-medium text-gray-600">Cari</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nomor pesanan atau nomor meja..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-600">Status</label>
                <select wire:model.live="filterStatus"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                    <option value="semua">Semua Status</option>
                    <option value="baru">Baru</option>
                    <option value="diproses">Diproses</option>
                    <option value="selesai">Selesai</option>
                    <option value="batal">Dibatalkan</option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-600">Dari Tanggal</label>
                <input type="date" wire:model.live="tanggalMulai"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-600">Sampai Tanggal</label>
                <input type="date" wire:model.live="tanggalSelesai"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
            </div>
        </div>

        <div class="mt-3 flex justify-end">
            <button type="button" wire:click="resetFilter" class="text-xs font-medium text-gray-600 hover:underline">
                Reset filter
            </button>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-700">
                <thead class="text-xs text-gray-600 uppercase bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3.5">Pesanan</th>
                        <th class="px-5 py-3.5">Waktu</th>
                        <th class="px-5 py-3.5">Meja</th>
                        <th class="px-5 py-3.5">Item</th>
                        <th class="px-5 py-3.5">Bayar</th>
                        <th class="px-5 py-3.5">Total</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    @forelse ($this->pesanans as $pesanan)
                        <tr wire:key="riwayat-{{ $pesanan->id }}" class="bg-white hover:bg-gray-50">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-semibold text-gray-900">ORD-{{ str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) }}</p>
                                <p class="text-xs text-gray-500">{{ $pesanan->user->name ?? '-' }}</p>
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ $pesanan->created_at->format('d/m/Y H:i') }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $pesanan->nomor_meja }}</td>

                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $pesanan->detail_pesanans_count }} menu</td>

                            <td class="px-5 py-3.5 whitespace-nowrap uppercase text-xs font-semibold text-gray-600">
                                {{ $pesanan->metode_pembayaran }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-gray-900">
                                Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span @class([
                                    'px-2.5 py-1 rounded-full text-xs font-medium border',
                                    'bg-sky-50 text-sky-700 border-sky-200' => $pesanan->status === 'baru',
                                    'bg-amber-50 text-amber-800 border-amber-200' => $pesanan->status === 'diproses',
                                    'bg-emerald-50 text-emerald-700 border-emerald-200' => $pesanan->status === 'selesai',
                                    'bg-rose-50 text-rose-700 border-rose-200' => $pesanan->status === 'batal',
                                ])>
                                    {{ ucfirst($pesanan->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-right">
                                <button type="button" wire:click="lihatStruk({{ $pesanan->id }})"
                                    class="rounded-lg px-3 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-50">
                                    Lihat Struk
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-500">
                                Tidak ada pesanan yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->pesanans->hasPages())
            <div class="p-4 border-t border-gray-200">
                {{ $this->pesanans->links() }}
            </div>
        @endif
    </div>

    <x-struk-modal :pesanan="$this->struk" />
</div>