<?php

use App\Models\Pesanan;
use App\Services\PesananService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    // baru | diproses | selesai (dibatasi di route dengan whereIn), tidak boleh diubah dari browser
    #[Locked]
    public string $status = 'baru';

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

    public function mount(string $status = 'baru'): void
    {
        abort_unless(in_array($status, ['baru', 'diproses', 'selesai'], true), 404);

        $this->status = $status;
    }

    // Jumlah pesanan per status, untuk lencana di tab
    #[Computed]
    public function jumlah()
    {
        return [
            'baru' => Pesanan::where('status', 'baru')->count(),
            'diproses' => Pesanan::where('status', 'diproses')->count(),
            'selesai' => Pesanan::where('status', 'selesai')->count(),
        ];
    }

    #[Computed]
    public function pesanans()
    {
        return Pesanan::query()
            ->with(['detailPesanans.menu:id,nama_menu,ukuran', 'user:id,name,role'])
            ->where('status', $this->status)
            // Antrian dikerjakan dari yang paling lama; yang selesai dari yang terbaru
            ->when(
                $this->status === 'selesai',
                fn ($q) => $q->latest('id')->limit(50),
                fn ($q) => $q->oldest('id'),
            )
            ->get();
    }

    // Satu-satunya jalan mengubah status. Aturan alur dijaga di PesananService (bukan di sini).
    // Bila dilanggar, ValidationException ditampilkan lewat $errors ('pesanan').
    public function ubahStatus(PesananService $service, int $id, string $tujuan): void
    {
        $this->resetErrorBag();

        $pesanan = $service->ubahStatus(auth()->user(), $id, $tujuan);

        session()->flash('message', 'Pesanan ORD-' . str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) . ' sekarang berstatus ' . ucfirst($pesanan->status) . '.');

        unset($this->pesanans, $this->jumlah);
    }

    public function batalkan(PesananService $service, int $id): void
    {
        $this->resetErrorBag();

        $pesanan = $service->batalkan(auth()->user(), $id);

        session()->flash('message', 'Pesanan ORD-' . str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) . ' dibatalkan dan stok bahan dikembalikan.');

        unset($this->pesanans, $this->jumlah);
    }
};
?>

{{-- Daftar disegarkan otomatis supaya pesanan baru (misalnya dari APK) langsung muncul --}}
<div wire:poll.15s class="mx-auto max-w-7xl space-y-5">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">
            @if ($status === 'baru') Pesanan Baru
            @elseif ($status === 'diproses') Sedang Diproses
            @else Pesanan Selesai
            @endif
        </h1>
        <p class="mt-1 text-sm text-gray-500">
            Ubah status satu per satu: Baru &rarr; Diproses &rarr; Selesai.
        </p>
    </div>

    @if (session()->has('message'))
        <div class="p-4 text-sm text-green-800 rounded-lg bg-green-50 border border-green-200">
            {{ session('message') }}
        </div>
    @endif

    @error('pesanan')
        <div class="p-4 text-sm text-rose-800 rounded-lg bg-rose-50 border border-rose-200">
            {{ $message }}
        </div>
    @enderror

    {{-- Tab status --}}
    <div class="flex flex-wrap gap-2">
        @foreach (['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $kunci => $label)
            <a href="{{ route('kasir-pesanan', $kunci) }}" wire:navigate
                @class([
                    'inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium border',
                    'bg-amber-700 text-white border-amber-700' => $status === $kunci,
                    'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' => $status !== $kunci,
                ])>
                {{ $label }}
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs',
                    'bg-white/20' => $status === $kunci,
                    'bg-gray-100 text-gray-600' => $status !== $kunci,
                ])>{{ $this->jumlah[$kunci] }}</span>
            </a>
        @endforeach
    </div>

    {{-- Daftar pesanan --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->pesanans as $pesanan)
            <div wire:key="pesanan-{{ $pesanan->id }}" class="flex flex-col rounded-xl border border-gray-200 bg-white">

                <div class="flex items-start justify-between border-b border-gray-100 px-5 py-4">
                    <div>
                        <p class="font-bold text-gray-900">ORD-{{ str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) }}</p>
                        <p class="mt-0.5 text-xs text-gray-500">
                            {{ $pesanan->created_at->format('d/m/Y H:i') }} &middot; {{ $pesanan->user->name ?? '-' }}
                        </p>
                    </div>

                    <span class="rounded-lg bg-gray-100 px-3 py-1 text-sm font-bold text-gray-800">
                        Meja {{ $pesanan->nomor_meja }}
                    </span>
                </div>

                <ul class="flex-1 space-y-1 px-5 py-4 text-sm text-gray-700">
                    @foreach ($pesanan->detailPesanans as $detail)
                        <li class="flex justify-between gap-3">
                            <span>
                                {{ $detail->menu->nama_menu }}
                                @if ($detail->menu->ukuran === 'large')
                                    <span class="text-xs text-gray-500">(Large)</span>
                                @endif
                            </span>
                            <span class="font-semibold">x{{ $detail->jumlah_porsi }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="flex items-center justify-between border-t border-gray-100 px-5 py-3 text-sm">
                    <span class="uppercase text-xs font-semibold text-gray-500">{{ $pesanan->metode_pembayaran }}</span>
                    <span class="font-bold text-gray-900">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-gray-100 px-5 py-3">
                    <button type="button" wire:click="lihatStruk({{ $pesanan->id }})"
                        class="rounded-lg px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-100">
                        Struk
                    </button>

                    <div class="ml-auto flex gap-2">
                        @if ($pesanan->status === 'baru')
                            <button type="button" wire:click="batalkan({{ $pesanan->id }})"
                                wire:confirm="Batalkan pesanan ORD-{{ str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) }}? Stok bahan akan dikembalikan."
                                class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                Batalkan
                            </button>

                            <button type="button" wire:click="ubahStatus({{ $pesanan->id }}, 'diproses')"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-amber-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-amber-800 disabled:opacity-50">
                                Proses
                            </button>
                        @elseif ($pesanan->status === 'diproses')
                            <button type="button" wire:click="ubahStatus({{ $pesanan->id }}, 'selesai')"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-50">
                                Tandai Selesai
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl border border-gray-200 bg-white px-5 py-12 text-center">
                <p class="font-medium text-gray-700">Tidak ada pesanan</p>
                <p class="mt-1 text-sm text-gray-500">Belum ada pesanan dengan status ini.</p>
            </div>
        @endforelse
    </div>

    <x-struk-modal :pesanan="$this->struk" />
</div>