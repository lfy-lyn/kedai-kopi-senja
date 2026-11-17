<?php

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public ?int $menuId = null;

    public string $kode_menu = '';
    public string $nama_menu = '';
    public $kategori_id = '';
    public string $ukuran = 'reguler';
    public $harga_jual = '';

    public string $search = '';
    public string $filterKategori = '';
    public string $filterStatus = 'semua';

    public bool $showForm = false;

    public function mount()
    {
        $this->generateKodeMenu();
    }

    #[Computed]
    public function menus()
    {
        return Menu::query()
            ->with('kategori')
            ->withCount('reseps')
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nama_menu', 'like', '%' . $this->search . '%')
                        ->orWhere('kode_menu', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filterKategori, function ($query) {
                $query->where('kategori_id', $this->filterKategori);
            })
            ->when($this->filterStatus === 'aktif', function ($query) {
                $query->where('is_aktif', true);
            })
            ->when($this->filterStatus === 'nonaktif', function ($query) {
                $query->where('is_aktif', false);
            })
            ->orderBy('nama_menu')
            ->orderBy('ukuran')
            ->get();
    }

    #[Computed]
    public function kategoris()
    {
        return Kategori::orderBy('nama_kategori')->get();
    }

    #[Computed]
    public function statistik()
    {
        return [
            'total' => Menu::count(),
            'aktif' => Menu::where('is_aktif', true)->count(),
            'nonaktif' => Menu::where('is_aktif', false)->count(),
            'tanpaResep' => Menu::doesntHave('reseps')->count(),
        ];
    }

    private function generateKodeMenu(): void
    {
        $lastKode = Menu::orderByDesc('id')->value('kode_menu');

        $nextNumber = $lastKode
            ? ((int) Str::after($lastKode, 'MNU-')) + 1
            : 1;

        $this->kode_menu = sprintf('MNU-%03d', $nextNumber);
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->generateKodeMenu();
        $this->resetValidation();

        $this->showForm = true;
    }

    public function editMenu(int $id): void
    {
        $menu = Menu::findOrFail($id);

        $this->menuId = $menu->id;
        $this->kode_menu = $menu->kode_menu;
        $this->nama_menu = $menu->nama_menu;
        $this->kategori_id = $menu->kategori_id ?? '';
        $this->ukuran = $menu->ukuran;
        $this->harga_jual = $menu->harga_jual;

        $this->resetValidation();
        $this->showForm = true;
    }

    public function saveMenu(): void
    {
        $validated = $this->validate([
            'kode_menu' => [
                'required',
                'string',
                'max:255',
                Rule::unique('menus', 'kode_menu')->ignore($this->menuId),
            ],
            'nama_menu' => ['required', 'string', 'max:255'],
            'kategori_id' => ['nullable', 'exists:kategoris,id'],
            'ukuran' => ['required', Rule::in(['reguler', 'large'])],
            'harga_jual' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
        ], [
            'kode_menu.required' => 'Kode menu wajib diisi.',
            'kode_menu.unique' => 'Kode menu sudah digunakan.',
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'kategori_id.exists' => 'Kategori tidak ditemukan.',
            'ukuran.required' => 'Ukuran menu wajib dipilih.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka.',
            'harga_jual.gt' => 'Harga jual harus lebih besar dari 0.',
        ]);

        // Mencegah kombinasi nama dan ukuran yang sama.
        $namaSudahAda = Menu::query()
            ->whereRaw('LOWER(TRIM(nama_menu)) = ?', [
                Str::lower(trim($validated['nama_menu'])),
            ])
            ->where('ukuran', $validated['ukuran'])
            ->when($this->menuId, function ($query) {
                $query->where('id', '!=', $this->menuId);
            })
            ->exists();

        if ($namaSudahAda) {
            $this->addError(
                'nama_menu',
                'Menu dengan nama dan ukuran tersebut sudah tersedia.'
            );

            return;
        }

        if ($this->menuId) {
            $menu = Menu::findOrFail($this->menuId);
            $menu->update($validated);

            $message = 'Menu berhasil diperbarui.';
        } else {
            Menu::create([
                ...$validated,
                'is_aktif' => true,
            ]);

            $message = 'Menu berhasil ditambahkan.';
        }

        $this->resetForm();
        unset($this->menus, $this->statistik);

        session()->flash('message', $message);
    }

    public function toggleStatus(int $id): void
    {
        $menu = Menu::findOrFail($id);

        $menu->update([
            'is_aktif' => !$menu->is_aktif,
        ]);

        unset($this->menus, $this->statistik);

        session()->flash(
            'message',
            $menu->is_aktif
                ? 'Menu berhasil diaktifkan.'
                : 'Menu berhasil dinonaktifkan.'
        );
    }

    public function resetForm(): void
    {
        $this->reset([
            'menuId',
            'nama_menu',
            'kategori_id',
            'ukuran',
            'harga_jual',
            'showForm',
        ]);

        $this->ukuran = 'reguler';
        $this->resetValidation();
    }
};
?>

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kelola Menu</h1>
            <p class="mt-1 text-sm text-gray-500">
                Kelola daftar produk, kategori, ukuran, dan harga jual.
            </p>
        </div>

        <button
            type="button"
            wire:click="openCreateForm"
            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700"
        >
            + Tambah Menu
        </button>
    </div>

    {{-- Flash message --}}
    @if (session()->has('message'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('message') }}
        </div>
    @endif

    {{-- Statistik --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Total Menu</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">
                {{ $this->statistik['total'] }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Menu Aktif</p>
            <p class="mt-2 text-2xl font-bold text-green-600">
                {{ $this->statistik['aktif'] }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Menu Nonaktif</p>
            <p class="mt-2 text-2xl font-bold text-gray-500">
                {{ $this->statistik['nonaktif'] }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4">
            <p class="text-sm text-gray-500">Belum Ada Resep</p>
            <p class="mt-2 text-2xl font-bold text-orange-600">
                {{ $this->statistik['tanpaResep'] }}
            </p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-600">
                    Cari Menu
                </label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Nama atau kode menu..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-600">
                    Kategori
                </label>
                <select
                    wire:model.live="filterKategori"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($this->kategoris as $kategori)
                        <option value="{{ $kategori->id }}">
                            {{ $kategori->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-600">
                    Status
                </label>
                <select
                    wire:model.live="filterStatus"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    <option value="semua">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Tabel menu --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
            <div>
                <h2 class="font-semibold text-gray-900">Daftar Menu</h2>
                <p class="mt-1 text-xs text-gray-500">
                    {{ $this->menus->count() }} menu ditemukan
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Menu</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Ukuran</th>
                        <th class="px-5 py-3">Harga Jual</th>
                        <th class="px-5 py-3">Resep</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($this->menus as $menu)
                        <tr wire:key="menu-{{ $menu->id }}" class="hover:bg-gray-50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-gray-900">
                                    {{ $menu->nama_menu }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $menu->kode_menu }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-gray-600">
                                {{ $menu->kategori?->nama_kategori ?? 'Tanpa kategori' }}
                            </td>

                            <td class="px-5 py-4">
                                <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                    {{ ucfirst($menu->ukuran) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 font-medium text-gray-900 whitespace-nowrap">
                                Rp{{ number_format($menu->harga_jual, 0, ',', '.') }}
                            </td>

                            <td class="px-5 py-4">
                                @if ($menu->reseps_count > 0)
                                    <span class="text-green-700">
                                        {{ $menu->reseps_count }} bahan
                                    </span>
                                @else
                                    <span class="text-orange-600">
                                        Belum ada
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-green-100 text-green-700' => $menu->is_aktif,
                                    'bg-gray-100 text-gray-600' => !$menu->is_aktif,
                                ])>
                                    {{ $menu->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-2 whitespace-nowrap">
                                    <a
                                        href="{{ route('kelola-resep', ['menu' => $menu->id]) }}"
                                        class="rounded-lg px-3 py-1.5 text-xs font-medium text-indigo-600 hover:bg-indigo-50"
                                    >
                                        Resep
                                    </a>

                                    <button
                                        type="button"
                                        wire:click="editMenu({{ $menu->id }})"
                                        class="rounded-lg px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-100"
                                    >
                                        Edit
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="toggleStatus({{ $menu->id }})"
                                        wire:confirm="{{ $menu->is_aktif ? 'Nonaktifkan menu ini?' : 'Aktifkan menu ini?' }}"
                                        class="rounded-lg px-3 py-1.5 text-xs font-medium {{ $menu->is_aktif ? 'text-red-600 hover:bg-red-50' : 'text-green-600 hover:bg-green-50' }}"
                                    >
                                        {{ $menu->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <p class="font-medium text-gray-700">
                                    Tidak ada menu ditemukan
                                </p>
                                <p class="mt-1 text-sm text-gray-500">
                                    Coba ubah pencarian atau filter.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Form --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white shadow-xl" wire:click.stop>

                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ $menuId ? 'Edit Menu' : 'Tambah Menu' }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Lengkapi informasi produk.
                        </p>
                    </div>

                    <button
                        type="button"
                        wire:click="resetForm"
                        class="text-2xl leading-none text-gray-400 hover:text-gray-700"
                    >
                        &times;
                    </button>
                </div>

                <form wire:submit="saveMenu" class="space-y-4 p-6">

                    {{-- Kode --}}
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">
                            Kode Menu
                        </label>

                        <input
                            type="text"
                            wire:model="kode_menu"
                            readonly
                            class="w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-500"
                        >

                        @error('kode_menu')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Nama --}}
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">
                            Nama Menu
                        </label>

                        <input
                            type="text"
                            wire:model="nama_menu"
                            placeholder="Contoh: Kopi Susu Aren"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        @error('nama_menu')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Kategori --}}
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">
                            Kategori
                        </label>

                        <select
                            wire:model="kategori_id"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Tanpa Kategori</option>

                            @foreach ($this->kategoris as $kategori)
                                <option value="{{ $kategori->id }}">
                                    {{ $kategori->nama_kategori }}
                                </option>
                            @endforeach
                        </select>

                        @error('kategori_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Ukuran --}}
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">
                            Ukuran
                        </label>

                        <select
                            wire:model="ukuran"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="reguler">Reguler</option>
                            <option value="large">Large</option>
                        </select>

                        @error('ukuran')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Harga --}}
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-gray-700">
                            Harga Jual
                        </label>

                        <div class="flex overflow-hidden rounded-lg border border-gray-300 focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500">
                            <span class="flex items-center border-r border-gray-300 bg-gray-50 px-3 text-sm text-gray-500">
                                Rp
                            </span>

                            <input
                                type="number"
                                wire:model="harga_jual"
                                min="1"
                                step="0.01"
                                placeholder="18000"
                                class="w-full border-0 px-3 py-2.5 text-sm focus:ring-0"
                            >
                        </div>

                        @error('harga_jual')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Actions --}}
                    <div class="flex justify-end gap-3 border-t border-gray-100 pt-5">
                        <button
                            type="button"
                            wire:click="resetForm"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="saveMenu">
                                {{ $menuId ? 'Simpan Perubahan' : 'Tambah Menu' }}
                            </span>

                            <span wire:loading wire:target="saveMenu">
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>