<?php

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Services\PesananService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public array $keranjang = [];

    public string $jenis_pesanan = 'dine_in';
    public $nomor_meja = '';
    public string $metode_pembayaran = 'tunai';

    public string $search = '';
    public string $filterKategori = '';

    #[Locked]
    public ?int $strukId = null;

    #[Computed]
    public function struk()
    {
        if (!$this->strukId) {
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

    #[Computed]
    public function menus()
    {
        return Menu::query()
            ->select('id', 'kategori_id', 'nama_menu', 'ukuran', 'harga_jual', 'is_aktif')
            ->with(['kategori:id,nama_kategori', 'reseps:id,menu_id,bahan_id,takaran', 'reseps.bahan:id,stok'])
            ->when($this->search, fn($q) => $q->where('nama_menu', 'like', '%' . $this->search . '%'))
            ->when($this->filterKategori, fn($q) => $q->where('kategori_id', $this->filterKategori))
            ->orderBy('nama_menu')
            ->orderBy('ukuran')
            ->get()
            ->map(
                fn(Menu $menu) => [
                    'id' => $menu->id,
                    'nama' => $menu->nama_menu,
                    'ukuran' => $menu->ukuran,
                    'kategori' => $menu->kategori?->nama_kategori,
                    'harga' => (int) round((float) $menu->harga_jual),
                    'status' => PesananService::statusMenu($menu),
                ],
            );
    }

    #[Computed]
    public function kategoris()
    {
        return Kategori::orderBy('nama_kategori')->get();
    }

    #[Computed]
    public function itemKeranjang()
    {
        if ($this->keranjang === []) {
            return collect();
        }

        $menus = Menu::whereIn('id', array_keys($this->keranjang))->get()->keyBy('id');

        return collect($this->keranjang)
            ->filter(fn($jumlah, $id) => $menus->has($id))
            ->map(function ($jumlah, $id) use ($menus) {
                $harga = (int) round((float) $menus[$id]->harga_jual);

                return [
                    'id' => $id,
                    'nama' => $menus[$id]->nama_menu,
                    'ukuran' => $menus[$id]->ukuran,
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'subtotal' => $harga * $jumlah,
                ];
            })
            ->values();
    }

    #[Computed]
    public function ringkasan()
    {
        return PesananService::hitungTagihan((int) $this->itemKeranjang->sum('subtotal'));
    }

    public function tambah(int $menuId): void
    {
        $menu = $this->menus->firstWhere('id', $menuId);

        if (!$menu || $menu['status'] !== 'tersedia') {
            return;
        }

        $this->keranjang[$menuId] = ($this->keranjang[$menuId] ?? 0) + 1;

        $this->resetErrorBag();
        unset($this->itemKeranjang, $this->ringkasan);
    }

    public function kurangi(int $menuId): void
    {
        if (!isset($this->keranjang[$menuId])) {
            return;
        }

        $this->keranjang[$menuId]--;

        if ($this->keranjang[$menuId] < 1) {
            unset($this->keranjang[$menuId]);
        }

        unset($this->itemKeranjang, $this->ringkasan);
    }

    public function ubahJumlah(int $menuId, mixed $jumlah): void
    {
        if (!array_key_exists($menuId, $this->keranjang)) {
            return;
        }

        $jumlah = filter_var($jumlah, FILTER_VALIDATE_INT);

        if ($jumlah === false || $jumlah < 1) {
            unset($this->keranjang[$menuId]);
        } else {
            $this->keranjang[$menuId] = $jumlah;
        }

        $this->resetErrorBag();
        unset($this->itemKeranjang, $this->ringkasan);
    }

    public function hapus(int $menuId): void
    {
        unset($this->keranjang[$menuId]);

        unset($this->itemKeranjang, $this->ringkasan);
    }

    public function kosongkan(): void
    {
        $this->reset('keranjang');
        $this->resetErrorBag();

        unset($this->itemKeranjang, $this->ringkasan);
    }

    public function updatedJenisPesanan(): void
    {
        if ($this->jenis_pesanan === 'take_away') {
            $this->nomor_meja = '';
            $this->resetValidation('nomor_meja');
        }
    }

    public function simpan(PesananService $service): void
    {
        $this->resetErrorBag();

        $this->validate(
            [
                'keranjang' => 'required|array|min:1',
                'jenis_pesanan' => 'required|in:dine_in,take_away',
                'nomor_meja' => ['nullable', 'required_if:jenis_pesanan,dine_in', 'integer', 'between:1,10'],
                'metode_pembayaran' => 'required|in:tunai,qris',
            ],
            [
                'keranjang.required' => 'Keranjang masih kosong.',
                'keranjang.min' => 'Tambahkan minimal satu menu.',
                'jenis_pesanan.in' => 'Jenis pesanan tidak valid.',
                'nomor_meja.required_if' => 'Nomor meja wajib diisi untuk pesanan Dine In.',
                'nomor_meja.integer' => 'Nomor meja harus berupa angka.',
                'nomor_meja.between' => 'Nomor meja harus antara 1 sampai 10.',
                'metode_pembayaran.in' => 'Metode pembayaran harus Tunai atau QRIS.',
            ],
        );

        $nomorMeja = $this->jenis_pesanan === 'dine_in' ? (int) $this->nomor_meja : null;

        $pesanan = $service->buat(auth()->user(), $this->keranjang, $nomorMeja, $this->metode_pembayaran);

        $this->reset(['keranjang', 'nomor_meja', 'jenis_pesanan']);

        $this->metode_pembayaran = 'tunai';
        $this->strukId = $pesanan->id;

        unset($this->menus, $this->itemKeranjang, $this->ringkasan);

        session()->flash('message', 'Pesanan ORD-' . str_pad($pesanan->id, 5, '0', STR_PAD_LEFT) . ' berhasil dibuat.');
    }
};
?>

<div class="mx-auto max-w-7xl space-y-5">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Buat Pesanan</h1>
        <p class="mt-1 text-sm text-gray-500">Pilih menu, atur jumlah, lalu simpan pesanan.</p>
    </div>

    @if (session()->has('message'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
            {{ session('message') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- KIRI: DAFTAR MENU --}}
        <div class="space-y-4 lg:col-span-2">

            <div class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-600">Cari Menu</label>
                        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nama menu..."
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-600">Kategori</label>
                        <select wire:model.live="filterKategori"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
                            <option value="">Semua Kategori</option>
                            @foreach ($this->kategoris as $kategori)
                                <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($this->menus as $menu)
                    @php $bisa = $menu['status'] === 'tersedia'; @endphp

                    <button type="button" wire:key="menu-{{ $menu['id'] }}" wire:click="tambah({{ $menu['id'] }})"
                        @disabled(!$bisa) @class([
                            'rounded-xl border p-4 text-left transition',
                            'border-gray-200 bg-white hover:border-amber-500 hover:shadow-xs cursor-pointer' => $bisa,
                            'border-gray-200 bg-gray-50 opacity-60 cursor-not-allowed' => !$bisa,
                        ])>
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-semibold text-gray-900">{{ $menu['nama'] }}</p>

                            @if ($menu['ukuran'] === 'large')
                                <span class="rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">
                                    Large
                                </span>
                            @endif
                        </div>

                        <p class="mt-0.5 text-xs text-gray-500">
                            {{ $menu['kategori'] ?? 'Tanpa kategori' }}
                        </p>

                        <div class="mt-3 flex items-center justify-between">
                            <p class="font-bold text-amber-700">
                                Rp{{ number_format($menu['harga'], 0, ',', '.') }}
                            </p>

                            @if ($menu['status'] === 'habis')
                                <span
                                    class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700">
                                    Habis
                                </span>
                            @elseif ($menu['status'] === 'nonaktif')
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">
                                    Nonaktif
                                </span>
                            @elseif ($menu['status'] === 'tanpa_resep')
                                <span
                                    class="rounded-full border border-orange-200 bg-orange-50 px-2.5 py-0.5 text-xs font-medium text-orange-700">
                                    Belum ada resep
                                </span>
                            @else
                                <span
                                    class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                    Tersedia
                                </span>
                            @endif
                        </div>
                    </button>
                @empty
                    <div class="col-span-full rounded-xl border border-gray-200 bg-white px-5 py-12 text-center">
                        <p class="font-medium text-gray-700">Menu tidak ditemukan</p>
                        <p class="mt-1 text-sm text-gray-500">Coba ubah pencarian atau kategori.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- KANAN: KERANJANG --}}
        <div class="lg:col-span-1">
            <div class="sticky top-0 overflow-hidden rounded-xl border border-gray-200 bg-white">

                <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                    <h2 class="font-bold text-gray-900">Keranjang</h2>

                    @if ($this->itemKeranjang->isNotEmpty())
                        <button type="button" wire:click="kosongkan" wire:confirm="Kosongkan keranjang?"
                            class="text-xs font-medium text-rose-600 hover:underline">
                            Kosongkan
                        </button>
                    @endif
                </div>

                <div class="max-h-72 divide-y divide-gray-100 overflow-y-auto">
                    @forelse ($this->itemKeranjang as $item)
                        <div wire:key="item-{{ $item['id'] }}"
                            class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-gray-900">
                                    {{ $item['nama'] }}

                                    @if ($item['ukuran'] === 'large')
                                        <span class="text-xs text-gray-500">(Large)</span>
                                    @endif
                                </p>

                                <p class="text-xs text-gray-500">
                                    Rp{{ number_format($item['harga'], 0, ',', '.') }}
                                </p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <button type="button" wire:click="kurangi({{ $item['id'] }})"
                                    class="grid size-8 place-content-center rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">
                                    &minus;
                                </button>

                                <input type="number" min="1" step="1" value="{{ $item['jumlah'] }}"
                                    wire:change="ubahJumlah({{ $item['id'] }}, $event.target.value)"
                                    wire:key="jumlah-{{ $item['id'] }}-{{ $item['jumlah'] }}"
                                    class="w-16 rounded-lg border border-gray-300 px-2 py-1.5 text-center text-sm font-semibold focus:border-amber-600 focus:ring-amber-600"
                                    aria-label="Jumlah {{ $item['nama'] }}">

                                <button type="button" wire:click="tambah({{ $item['id'] }})"
                                    class="grid size-8 place-content-center rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">
                                    +
                                </button>

                                <button type="button" wire:click="hapus({{ $item['id'] }})"
                                    class="ml-1 text-gray-400 hover:text-rose-600" title="Hapus">
                                    &times;
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-10 text-center text-sm text-gray-500">
                            Keranjang masih kosong.<br>
                            Klik menu di sebelah kiri untuk menambah.
                        </p>
                    @endforelse
                </div>

                {{-- Rincian biaya --}}
                <div class="space-y-1.5 border-t border-gray-200 bg-gray-50 px-5 py-4 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal</span>
                        <span>Rp{{ number_format($this->ringkasan['subtotal'], 0, ',', '.') }}</span>
                    </div>

                    <div class="flex justify-between text-gray-600">
                        <span>Service (5%)</span>
                        <span>Rp{{ number_format($this->ringkasan['service'], 0, ',', '.') }}</span>
                    </div>

                    <div class="flex justify-between text-gray-600">
                        <span>Pajak (10%)</span>
                        <span>Rp{{ number_format($this->ringkasan['pajak'], 0, ',', '.') }}</span>
                    </div>

                    <div class="flex justify-between border-t border-gray-200 pt-2 text-base font-bold text-gray-900">
                        <span>Total</span>
                        <span>Rp{{ number_format($this->ringkasan['total'], 0, ',', '.') }}</span>
                    </div>
                </div>

                {{-- Form pesanan --}}
                <form wire:submit="simpan" class="space-y-4 border-t border-gray-200 p-5">

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-900">
                            Jenis Pesanan
                        </label>

                        <select wire:model.live="jenis_pesanan"
                            class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-amber-600 focus:ring-amber-600">
                            <option value="dine_in">Dine In</option>
                            <option value="take_away">Take Away</option>
                        </select>

                        @error('jenis_pesanan')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        @if ($jenis_pesanan === 'dine_in')
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-900">
                                    Nomor Meja
                                </label>

                                <input type="number" wire:model="nomor_meja" min="1" max="10"
                                    placeholder="1 - 10"
                                    class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-amber-600 focus:ring-amber-600">

                                @error('nomor_meja')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-900">
                                    Nomor Meja
                                </label>

                                <div class="rounded-lg border border-gray-200 bg-gray-100 p-2.5 text-sm text-gray-500">
                                    Tidak diperlukan
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-900">
                                Pembayaran
                            </label>

                            <select wire:model="metode_pembayaran"
                                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 text-sm text-gray-900 focus:border-amber-600 focus:ring-amber-600">
                                <option value="tunai">Tunai</option>
                                <option value="qris">QRIS</option>
                            </select>

                            @error('metode_pembayaran')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Pesanan ditolak --}}
                    @if ($errors->has('keranjang'))
                        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                            <p class="font-semibold">Pesanan tidak dapat dibuat:</p>

                            <ul class="mt-2 list-disc space-y-1 pl-4 text-xs">
                                @foreach ($errors->get('keranjang') as $pesan)
                                    <li>{{ $pesan }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <button type="submit" wire:loading.attr="disabled" wire:target="simpan"
                        @disabled($this->itemKeranjang->isEmpty())
                        class="w-full rounded-lg bg-amber-700 px-4 py-2.5 text-sm font-medium text-white hover:bg-amber-800 disabled:cursor-not-allowed disabled:opacity-50">
                        <span wire:loading.remove wire:target="simpan">Buat Pesanan</span>
                        <span wire:loading wire:target="simpan">Memproses...</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Struk --}}
    <x-struk-modal :pesanan="$this->struk" />
</div>
