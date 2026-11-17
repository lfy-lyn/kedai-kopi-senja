<?php

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public ?int $selectedMenuId = null;
    public ?int $resepId = null;

    public $bahanId = '';
    public $takaran = '';

    public bool $showForm = false;
    public string $searchMenu = '';

    public function mount()
    {
        $this->selectedMenuId = Menu::query()->orderBy('nama_menu')->value('id');
    }

    #[Computed]
    public function menus()
    {
        return Menu::query()
            ->withCount('reseps')
            ->with('kategori')
            ->when($this->searchMenu, function ($query) {
                $query->where('nama_menu', 'like', '%' . $this->searchMenu . '%');
            })
            ->orderBy('nama_menu')
            ->get();
    }

    #[Computed]
    public function selectedMenu()
    {
        if (!$this->selectedMenuId) {
            return null;
        }

        return Menu::with('kategori', 'reseps.bahan')->find($this->selectedMenuId);
    }

    #[Computed]
    public function bahans()
    {
        return Bahan::query()->orderBy('nama_bahan')->get();
    }

    public function updatedSelectedMenuId()
    {
        $this->resetForm();
        $this->resetValidation();
    }

    public function openCreateForm()
    {
        if (!$this->selectedMenu) {
            return;
        }

        $this->resetForm();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function editResep(int $id)
    {
        $resep = Resep::query()->where('menu_id', $this->selectedMenuId)->findOrFail($id);

        $this->resepId = $resep->id;
        $this->bahanId = (string) $resep->bahan_id;
        $this->takaran = $resep->takaran;

        $this->resetValidation();
        $this->showForm = true;
    }

    public function saveResep()
    {
        if (!$this->selectedMenu) {
            return;
        }

        $validated = $this->validate(
            [
                'bahanId' => ['required', 'exists:bahans,id', Rule::unique('reseps', 'bahan_id')->where(fn($query) => $query->where('menu_id', $this->selectedMenuId))->ignore($this->resepId)],
                'takaran' => ['required', 'numeric', 'gt:0'],
            ],
            [
                'bahanId.required' => 'Pilih bahan terlebih dahulu.',
                'bahanId.exists' => 'Bahan tidak ditemukan.',
                'bahanId.unique' => 'Bahan tersebut sudah ada dalam resep menu ini.',
                'takaran.required' => 'Takaran wajib diisi.',
                'takaran.numeric' => 'Takaran harus berupa angka.',
                'takaran.gt' => 'Takaran harus lebih besar dari 0.',
            ],
        );

        if ($this->resepId) {
            $resep = Resep::where('menu_id', $this->selectedMenuId)->findOrFail($this->resepId);

            $resep->update([
                'bahan_id' => $validated['bahanId'],
                'takaran' => $validated['takaran'],
            ]);
        } else {
            Resep::create([
                'menu_id' => $this->selectedMenuId,
                'bahan_id' => $validated['bahanId'],
                'takaran' => $validated['takaran'],
            ]);
        }

        $isUpdate = $this->resepId !== null;

        $this->resetForm();
        unset($this->selectedMenu, $this->menus);

        session()->flash('message', $isUpdate ? 'Resep berhasil diperbarui.' : 'Bahan berhasil ditambahkan ke resep.');
    }
    
    public function deleteResep(int $id)
    {
        $resep = Resep::query()->where('menu_id', $this->selectedMenuId)->findOrFail($id);

        $resep->delete();

        unset($this->selectedMenu, $this->menus);

        session()->flash('message', 'Bahan berhasil dihapus dari resep.');
    }

    public function resetForm()
    {
        $this->reset(['resepId', 'bahanId', 'takaran', 'showForm']);
        $this->resetValidation();
    }
};
?>

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kelola Resep</h1>
            <p class="mt-1 text-sm text-gray-500">
                Atur komposisi bahan dan takaran untuk setiap menu.
            </p>
        </div>
    </div>

    {{-- Flash message --}}
    @if (session()->has('message'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('message') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- Daftar menu --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white lg:col-span-1">
            <div class="border-b border-gray-200 p-4">
                <h2 class="font-semibold text-gray-900">Daftar Menu</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Pilih menu untuk mengatur resepnya.
                </p>

                <div class="mt-4">
                    <input type="text" wire:model.live.debounce.300ms="searchMenu" placeholder="Cari nama menu..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>

            <div class="max-h-[600px] divide-y divide-gray-100 overflow-y-auto">
                @forelse ($this->menus as $menu)
                    <button type="button" wire:click="$set('selectedMenuId', {{ $menu->id }})"
                        @class([
                            'flex w-full items-center justify-between gap-3 px-4 py-4 text-left transition',
                            'bg-indigo-50 border-l-4 border-indigo-600' =>
                                $selectedMenuId === $menu->id,
                            'hover:bg-gray-50' => $selectedMenuId !== $menu->id,
                        ])>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-gray-900">
                                {{ $menu->nama_menu }}
                            </p>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ $menu->kode_menu }}
                                @if ($menu->kategori)
                                    · {{ $menu->kategori->nama_kategori }}
                                @endif
                            </p>
                        </div>

                        <span @class([
                            'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                            'bg-green-100 text-green-700' => $menu->reseps_count > 0,
                            'bg-red-100 text-red-700' => $menu->reseps_count === 0,
                        ])>
                            {{ $menu->reseps_count }} bahan
                        </span>
                    </button>
                @empty
                    <div class="p-6 text-center text-sm text-gray-500">
                        Menu tidak ditemukan.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Detail resep --}}
        <div class="space-y-6 lg:col-span-2">
            @if ($this->selectedMenu)
                {{-- Informasi menu --}}
                <div class="rounded-xl border border-gray-200 bg-white p-5">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-bold text-gray-900">
                                    {{ $this->selectedMenu->nama_menu }}
                                </h2>

                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-medium',
                                    'bg-green-100 text-green-700' => $this->selectedMenu->reseps->isNotEmpty(),
                                    'bg-red-100 text-red-700' => $this->selectedMenu->reseps->isEmpty(),
                                ])>
                                    {{ $this->selectedMenu->reseps->isNotEmpty() ? 'Resep tersedia' : 'Belum ada resep' }}
                                </span>
                            </div>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $this->selectedMenu->kode_menu }}
                                · {{ $this->selectedMenu->kategori?->nama_kategori ?? 'Tanpa kategori' }}
                            </p>

                            <p class="mt-2 text-sm text-gray-600">
                                Harga jual:
                                <span class="font-semibold text-gray-900">
                                    Rp{{ number_format($this->selectedMenu->harga_jual, 0, ',', '.') }}
                                </span>
                            </p>
                        </div>

                        <button type="button" wire:click="openCreateForm"
                            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                            + Tambah Bahan
                        </button>
                    </div>
                </div>

                {{-- Tabel resep --}}
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
                    <div class="border-b border-gray-200 px-5 py-4">
                        <h3 class="font-semibold text-gray-900">Komposisi Resep</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Daftar bahan yang dibutuhkan untuk membuat satu porsi menu.
                        </p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="px-5 py-3">Bahan</th>
                                    <th class="px-5 py-3">Takaran</th>
                                    <th class="px-5 py-3">Harga Satuan</th>
                                    <th class="px-5 py-3">Subtotal HPP</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @forelse ($this->selectedMenu->reseps as $resep)
                                    <tr wire:key="resep-{{ $resep->id }}">
                                        <td class="px-5 py-4">
                                            <p class="font-medium text-gray-900">
                                                {{ $resep->bahan->nama_bahan }}
                                            </p>
                                            <p class="mt-1 text-xs text-gray-500">
                                                {{ $resep->bahan->kode_bahan }}
                                            </p>
                                        </td>

                                        <td class="px-5 py-4 whitespace-nowrap">
                                            {{ number_format($resep->takaran, 2, ',', '.') }}
                                            {{ $resep->bahan->satuan_dasar }}
                                        </td>

                                        <td class="px-5 py-4 whitespace-nowrap">
                                            Rp{{ number_format($resep->bahan->harga_bahan ?? 0, 2, ',', '.') }}
                                        </td>

                                        <td class="px-5 py-4 whitespace-nowrap font-medium text-gray-900">
                                            Rp{{ number_format((float) $resep->takaran * (float) ($resep->bahan->harga_bahan ?? 0), 2, ',', '.') }}
                                        </td>

                                        <td class="px-5 py-4">
                                            <div class="flex justify-end gap-2">
                                                <button type="button" wire:click="editResep({{ $resep->id }})"
                                                    class="rounded-lg px-3 py-1.5 text-xs font-medium text-indigo-600 hover:bg-indigo-50">
                                                    Edit
                                                </button>

                                                <button type="button" wire:click="deleteResep({{ $resep->id }})"
                                                    wire:confirm="Yakin ingin menghapus bahan ini dari resep?"
                                                    class="rounded-lg px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-12 text-center">
                                            <p class="font-medium text-gray-700">
                                                Resep belum dibuat
                                            </p>
                                            <p class="mt-1 text-sm text-gray-500">
                                                Tambahkan bahan untuk membuat resep menu ini.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Total HPP --}}
                    @if ($this->selectedMenu->reseps->isNotEmpty())
                        <div
                            class="flex flex-col justify-between gap-2 border-t border-gray-200 bg-gray-50 px-5 py-4 sm:flex-row sm:items-center">
                            <div>
                                <p class="text-sm text-gray-500">
                                    Total estimasi HPP per porsi
                                </p>
                                <p class="text-xs text-gray-400">
                                    Berdasarkan harga bahan yang tersimpan.
                                </p>
                            </div>

                            <p class="text-xl font-bold text-indigo-700">
                                Rp{{ number_format(
                                    $this->selectedMenu->reseps->sum(fn($resep) => (float) $resep->takaran * (float) ($resep->bahan->harga_bahan ?? 0)),
                                    2,
                                    ',',
                                    '.',
                                ) }}
                            </p>
                        </div>
                    @endif
                </div>
            @elseif ($this->menus->isEmpty())
                <div class="rounded-xl border border-gray-200 bg-white p-12 text-center">
                    <h3 class="font-semibold text-gray-900">Belum ada data menu</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Tambahkan menu terlebih dahulu sebelum membuat resep.
                    </p>
                </div>
            @else
                <div class="rounded-xl border border-gray-200 bg-white p-12 text-center">
                    <p class="font-medium text-gray-700">Pilih menu terlebih dahulu</p>
                    <p class="mt-1 text-sm text-gray-500">
                        Pilih salah satu menu dari daftar di sebelah kiri.
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal tambah/edit resep --}}
    @if ($showForm && $this->selectedMenu)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white shadow-xl" wire:click.stop>
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ $resepId ? 'Edit Bahan Resep' : 'Tambah Bahan Resep' }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ $this->selectedMenu->nama_menu }}
                        </p>
                    </div>

                    <button type="button" wire:click="resetForm"
                        class="text-2xl leading-none text-gray-400 hover:text-gray-700">
                        &times;
                    </button>
                </div>

                <form wire:submit="saveResep" class="space-y-5 p-6">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Pilih Bahan
                        </label>

                        <select wire:model="bahanId"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">-- Pilih bahan --</option>

                            @foreach ($this->bahans as $bahan)
                                <option value="{{ $bahan->id }}">
                                    {{ $bahan->nama_bahan }} ({{ $bahan->satuan_dasar }})
                                </option>
                            @endforeach
                        </select>

                        @error('bahanId')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Takaran per Porsi
                        </label>

                        <input type="number" step="0.01" min="0.01" wire:model="takaran"
                            placeholder="Contoh: 15"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                        <p class="mt-1 text-xs text-gray-500">
                            Masukkan jumlah dalam satuan dasar bahan (g, ml, atau pcs).
                        </p>

                        @error('takaran')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-3 border-t border-gray-100 pt-5">
                        <button type="button" wire:click="resetForm"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>

                        <button type="submit" wire:loading.attr="disabled"
                            class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="saveResep">
                                {{ $resepId ? 'Simpan Perubahan' : 'Tambah ke Resep' }}
                            </span>
                            <span wire:loading wire:target="saveResep">
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
