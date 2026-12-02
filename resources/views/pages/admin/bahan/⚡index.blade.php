<?php

use App\Models\Bahan;
use App\Services\SupplierService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $nama_bahan = '';
    public $satuan_dasar = 'g';
    public $batas_minimum = 0;
    public $harga_bahan = null;

    public $showform = false;
    public ?int $bahanId = null;

    /*
    |--------------------------------------------------------------------------
    | Normalisasi dan Validasi Nama Bahan
    |--------------------------------------------------------------------------
    */

    private function namaBahanSudahAda(string $nama, ?int $ignoreId = null): bool
    {
        $namaNormal = Str::lower(Str::squish($nama));

        return Bahan::query()
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->get(['id', 'nama_bahan'])
            ->contains(fn ($bahan) =>
                Str::lower(Str::squish($bahan->nama_bahan)) === $namaNormal
            );
    }

    private function rulesNamaBahan(): array
    {
        return [
            'nama_bahan' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if ($this->namaBahanSudahAda($value, $this->bahanId)) {
                        $fail('Nama bahan sudah terdaftar.');
                    }
                },
            ],
            'satuan_dasar' => 'required|in:g,ml,pcs',
            'batas_minimum' => 'required|numeric|min:0',
            'harga_bahan' => 'nullable|numeric|min:0',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Tambah Bahan
    |--------------------------------------------------------------------------
    */

    public function createBahan()
    {
        $this->nama_bahan = Str::squish($this->nama_bahan);

        $validated = $this->validate($this->rulesNamaBahan());

        $lastkode = Bahan::latest('id')->value('kode_bahan');

        $kode_bahan = sprintf(
            'BHN-%03d',
            $lastkode
                ? (int) Str::after($lastkode, 'BHN-') + 1
                : 1
        );

        Bahan::create([
            'kode_bahan' => $kode_bahan,
            'nama_bahan' => $validated['nama_bahan'],
            'satuan_dasar' => $validated['satuan_dasar'],
            'batas_minimum' => $validated['batas_minimum'],
            'harga_bahan' => $validated['harga_bahan'],
            'tggl_update_harga' => $validated['harga_bahan'] !== null
                ? now()->toDateString()
                : null,
            'harga_disinkronkan_pada' => null,
            'stok' => 0,
        ]);

        $this->resetForm();

        session()->flash('message', 'Bahan berhasil ditambahkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Bahan
    |--------------------------------------------------------------------------
    */

    public function editBahan($bahanId)
    {
        $bahan = Bahan::findOrFail($bahanId);

        $this->bahanId = $bahan->id;
        $this->nama_bahan = $bahan->nama_bahan;
        $this->satuan_dasar = $bahan->satuan_dasar;
        $this->batas_minimum = $bahan->batas_minimum;
        $this->harga_bahan = $bahan->harga_bahan;

        $this->resetValidation();

        $this->showform = true;
    }

    /*
    |--------------------------------------------------------------------------
    | Update Bahan
    |--------------------------------------------------------------------------
    */

    public function updateBahan()
    {
        $this->nama_bahan = Str::squish($this->nama_bahan);

        $validated = $this->validate($this->rulesNamaBahan());

        $bahan = Bahan::findOrFail($this->bahanId);

        $hargaBerubah = (string) $bahan->harga_bahan !== (string) $validated['harga_bahan'];

        $bahan->update([
            'nama_bahan' => $validated['nama_bahan'],
            'satuan_dasar' => $validated['satuan_dasar'],
            'batas_minimum' => $validated['batas_minimum'],
            'harga_bahan' => $validated['harga_bahan'],
            'tggl_update_harga' => $hargaBerubah
                ? ($validated['harga_bahan'] !== null
                    ? now()->toDateString()
                    : null)
                : $bahan->tggl_update_harga,

            // Harga manual bukan hasil sinkronisasi terbaru dari Supplier API.
            'harga_disinkronkan_pada' => $hargaBerubah
                ? null
                : $bahan->harga_disinkronkan_pada,
        ]);

        $this->resetForm();

        session()->flash('message', 'Bahan berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | Reset dan Form
    |--------------------------------------------------------------------------
    */

    private function resetForm()
    {
        $this->reset([
            'nama_bahan',
            'batas_minimum',
            'harga_bahan',
            'bahanId',
        ]);

        $this->satuan_dasar = 'g';
        $this->showform = false;

        $this->resetValidation();
    }

    public function openCreateForm()
    {
        $this->resetForm();
        $this->showform = true;
    }

    /*
    |--------------------------------------------------------------------------
    | Sinkronisasi Harga Supplier API
    |--------------------------------------------------------------------------
    */

    public function syncHargaBahan(SupplierService $supplier)
    {
        try {
            $response = $supplier->getHargaBahan();

            $tanggalUpdate = $response['diperbarui'];
            $dataHarga = $response['data'];

            $tanggalValid = \DateTime::createFromFormat('!Y-m-d', $tanggalUpdate);

            if (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $tanggalUpdate) {
                throw new \RuntimeException('Tanggal pembaruan dari Supplier API tidak valid.');
            }

            foreach ($dataHarga as $item) {
                if (
                    !isset($item['kode'], $item['satuan_dasar'], $item['harga_per_satuan']) ||
                    !in_array($item['satuan_dasar'], ['g', 'ml', 'pcs'], true) ||
                    !is_numeric($item['harga_per_satuan']) ||
                    $item['harga_per_satuan'] < 0
                ) {
                    throw new \RuntimeException('Data harga dari Supplier API tidak valid.');
                }
            }

            $jumlahUpdate = 0;
            $jumlahDilewati = 0;

            // Simpan waktu sinkronisasi aplikasi dalam UTC.
            $waktuSinkronisasi = now('UTC');

            DB::transaction(function () use (
                $dataHarga,
                $tanggalUpdate,
                $waktuSinkronisasi,
                &$jumlahUpdate,
                &$jumlahDilewati
            ) {
                foreach ($dataHarga as $item) {
                    $bahan = Bahan::where('kode_bahan', $item['kode'])
                        ->lockForUpdate()
                        ->first();

                    if (!$bahan || $bahan->satuan_dasar !== $item['satuan_dasar']) {
                        $jumlahDilewati++;
                        continue;
                    }

                    $bahan->update([
                        'harga_bahan' => $item['harga_per_satuan'],
                        'tggl_update_harga' => $tanggalUpdate,
                        'harga_disinkronkan_pada' => $waktuSinkronisasi,
                    ]);

                    $jumlahUpdate++;
                }
            });

            session()->flash(
                'message',
                "Sinkronisasi berhasil. {$jumlahUpdate} harga diperbarui, {$jumlahDilewati} data dilewati."
            );
        } catch (\Throwable $e) {
            Log::error('Sinkronisasi harga bahan gagal.', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            session()->flash('error', 'Sinkronisasi gagal. Harga lama tetap digunakan.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Statistik
    |--------------------------------------------------------------------------
    */

    #[Computed]
    public function totalBahan()
    {
        return Bahan::count();
    }

    #[Computed]
    public function bahanMenipis()
    {
        return Bahan::whereColumn('stok', '<=', 'batas_minimum')->count();
    }

    /*
    |--------------------------------------------------------------------------
    | Pencarian dan Pagination
    |--------------------------------------------------------------------------
    */

    public function updatingSearch()
    {
        $this->resetPage();
    }

    #[Computed]
    public function bahans()
    {
        return Bahan::query()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nama_bahan', 'like', '%' . $this->search . '%')
                        ->orWhere('kode_bahan', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('nama_bahan', 'asc')
            ->paginate(5);
    }
};
?>

<div class="relative mt-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

    {{-- Header --}}
    <div class="flex flex-col gap-4 border-b border-gray-200 p-5 sm:flex-row sm:items-center sm:justify-between">

        {{-- Flash Messages --}}
        @if (session()->has('message'))
            <div wire:key="msg-{{ microtime(true) }}"
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 3000)"
                x-show="show"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-2"
                class="absolute top-4 left-1/2 z-50 w-max max-w-[90%] -translate-x-1/2 rounded-lg border border-green-200 bg-green-50 px-5 py-3 text-sm text-green-700 shadow-md">
                {{ session('message') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div wire:key="err-{{ microtime(true) }}"
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 4000)"
                x-show="show"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-2"
                class="absolute top-4 left-1/2 z-50 w-max max-w-[90%] -translate-x-1/2 rounded-lg border border-red-200 bg-red-50 px-5 py-3 text-sm text-red-700 shadow-md">
                {{ session('error') }}
            </div>
        @endif

        <div>
            <h2 class="text-lg font-semibold text-gray-900">
                Daftar Bahan
            </h2>
            <p class="mt-1 text-sm text-gray-500">
                Kelola bahan baku dan pantau ketersediaan stok kafe.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            {{-- Sinkronisasi Harga --}}
            <button type="button"
                wire:click="syncHargaBahan"
                wire:loading.attr="disabled"
                wire:target="syncHargaBahan"
                class="inline-flex items-center gap-2 rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-700 transition hover:bg-amber-100 disabled:opacity-50">

                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M16.5 8A6.5 6.5 0 0 0 5.2 4.2L3.5 6m0 0V2.5M3.5 6H7m-3.5 6A6.5 6.5 0 0 0 14.8 15.8l1.7-1.8m0 0v3.5m0-3.5H13" />
                </svg>

                <span wire:loading.remove wire:target="syncHargaBahan">
                    Sinkronisasi Harga
                </span>

                <span wire:loading wire:target="syncHargaBahan">
                    Sedang Sinkronisasi...
                </span>
            </button>

            {{-- Tambah Bahan --}}
            <button type="button"
                wire:click="openCreateForm"
                class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-amber-600 focus:ring-4 focus:ring-amber-200">

                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 5v14m-7-7h14" />
                </svg>

                Tambah Bahan
            </button>

        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid gap-4 border-b border-gray-200 p-5 sm:grid-cols-2">

        {{-- Total Bahan --}}
        <div class="flex items-center gap-4 rounded-lg border border-gray-200 p-4">
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M4 7.5 12 3l8 4.5M4 7.5V17l8 4 8-4V7.5M4 7.5l8 4.5m8-4.5-8 4.5m0 0V21" />
                </svg>
            </div>

            <div>
                <p class="text-sm font-medium text-gray-500">Total Bahan</p>
                <p class="text-2xl font-bold text-gray-900">
                    {{ $this->totalBahan }}
                </p>
            </div>
        </div>

        {{-- Bahan Menipis --}}
        <div class="flex items-center gap-4 rounded-lg border border-red-200 bg-red-50/50 p-4">
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-red-100 text-red-600">
                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 9v4m0 4h.01M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3l-7.5-13.1a2 2 0 0 0-3.4 0Z" />
                </svg>
            </div>

            <div>
                <p class="text-sm font-medium text-red-600">Bahan Menipis</p>
                <p class="text-2xl font-bold text-red-700">
                    {{ $this->bahanMenipis }}
                </p>
                <p class="text-xs text-red-500">
                    Stok menyentuh atau di bawah batas minimum
                </p>
            </div>
        </div>

    </div>

    {{-- Search Bar --}}
    <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">

        <div class="relative w-full sm:max-w-sm">
            <div class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3">
                <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m19 19-4-4m2-5A7 7 0 1 1 3 10a7 7 0 0 1 14 0Z" />
                </svg>
            </div>

            <input type="search"
                wire:model.live.debounce.300ms="search"
                class="block w-full rounded-lg border border-gray-300 bg-gray-50 p-2.5 ps-10 text-sm text-gray-900 focus:border-amber-500 focus:ring-amber-500"
                placeholder="Cari nama atau kode bahan...">
        </div>

        <p class="text-sm text-gray-500">
            Menampilkan {{ $this->bahans->count() }}
            dari {{ $this->bahans->total() }} bahan
        </p>

    </div>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-gray-500">

            <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                <tr>
                    <th class="px-6 py-4 font-semibold">Kode Bahan</th>
                    <th class="px-6 py-4 font-semibold">Nama Bahan</th>
                    <th class="px-6 py-4 font-semibold">Satuan</th>
                    <th class="px-6 py-4 font-semibold">Stok</th>
                    <th class="px-6 py-4 font-semibold">Batas Minimum</th>
                    <th class="px-6 py-4 font-semibold">Harga</th>
                    <th class="px-6 py-4 font-semibold">Tanggal Update Harga</th>
                    <th class="px-6 py-4 text-center font-semibold">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">

                @forelse ($this->bahans as $bahan)

                    @php
                        $stokMenipis = $bahan->stok <= $bahan->batas_minimum;
                    @endphp

                    <tr wire:key="bahan-{{ $bahan->id }}" class="transition hover:bg-gray-50">

                        <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-600">
                            {{ $bahan->kode_bahan }}
                        </td>

                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="font-medium {{ $stokMenipis ? 'text-red-600' : 'text-gray-900' }}">
                                {{ $bahan->nama_bahan }}
                            </span>

                            @if ($stokMenipis)
                                <span class="ml-2 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">
                                    Menipis
                                </span>
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700">
                                {{ strtoupper($bahan->satuan_dasar) }}
                            </span>
                        </td>

                        <td class="whitespace-nowrap px-6 py-4 font-medium {{ $stokMenipis ? 'text-red-600' : 'text-gray-700' }}">
                            {{ number_format($bahan->stok, 2, ',', '.') }}
                        </td>

                        <td class="whitespace-nowrap px-6 py-4 text-center">
                            {{ number_format($bahan->batas_minimum, 2, ',', '.') }}
                        </td>

                        <td class="whitespace-nowrap px-6 py-4">
                            {{ $bahan->harga_bahan !== null ? 'Rp ' . number_format($bahan->harga_bahan, 0, ',', '.') : '-' }}
                        </td>

                        {{-- Tanggal Update dan Waktu Sinkronisasi --}}
                        <td class="min-w-64 px-6 py-4">
                            @if ($bahan->harga_bahan !== null && $bahan->tggl_update_harga)
                                <div class="space-y-1">

                                    {{-- Tanggal dari Supplier API atau update manual --}}
                                    <p class="font-medium text-gray-800">
                                        {{ Carbon::parse($bahan->tggl_update_harga)->locale('id')->translatedFormat('l, d F Y') }}
                                    </p>

                                    {{-- Waktu aplikasi terakhir menyinkronkan harga dari Supplier --}}
                                    @if ($bahan->harga_disinkronkan_pada)
                                        <p class="text-xs text-gray-500">
                                            Sinkronisasi API:
                                            {{ Carbon::parse($bahan->harga_disinkronkan_pada)->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y \p\u\k\u\l H.i') }}
                                            WIB
                                        </p>
                                    @else
                                        <p class="text-xs text-gray-400">
                                            Belum disinkronkan dari Supplier
                                        </p>
                                    @endif

                                </div>
                            @else
                                -
                            @endif
                        </td>

                        <td class="whitespace-nowrap px-6 py-4 text-center">
                            <button type="button"
                                wire:click="editBahan({{ $bahan->id }})"
                                class="rounded-lg border border-amber-300 px-3 py-1.5 text-xs font-medium text-amber-700 transition hover:bg-amber-50">
                                Edit
                            </button>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <p class="font-medium text-gray-700">
                                {{ $search ? 'Bahan tidak ditemukan' : 'Belum ada data bahan' }}
                            </p>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $search
                                    ? 'Coba gunakan kata kunci pencarian lain.'
                                    : 'Tambahkan bahan baku untuk mulai mengelola inventaris.' }}
                            </p>
                        </td>
                    </tr>

                @endforelse

            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if ($this->bahans->hasPages())
        <div class="border-t border-gray-200 px-5 py-4">
            {{ $this->bahans->links() }}
        </div>
    @endif

    {{-- Form Tambah/Edit Bahan --}}
    @if ($showform)

        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">

            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">

                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-xl font-bold text-gray-800">
                        {{ $bahanId ? 'Edit Bahan' : 'Tambah Bahan' }}
                    </h2>

                    <button type="button"
                        wire:click="$set('showform', false)"
                        class="text-gray-500 hover:text-gray-800">
                        ✕
                    </button>
                </div>

                <form wire:submit="{{ $bahanId ? 'updateBahan' : 'createBahan' }}" class="space-y-4">

                    {{-- Nama Bahan --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Nama Bahan
                        </label>

                        <input type="text"
                            wire:model="nama_bahan"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none"
                            placeholder="Contoh: Gula Pasir">

                        @error('nama_bahan')
                            <span class="text-sm text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Satuan --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Satuan Dasar
                        </label>

                        <select wire:model="satuan_dasar"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2">
                            <option value="g">Gram (g)</option>
                            <option value="ml">Mililiter (ml)</option>
                            <option value="pcs">Pieces (pcs)</option>
                        </select>

                        @error('satuan_dasar')
                            <span class="text-sm text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Batas Minimum --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Batas Minimum
                        </label>

                        <input type="number"
                            step="0.01"
                            min="0"
                            wire:model="batas_minimum"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2"
                            placeholder="0">

                        @error('batas_minimum')
                            <span class="text-sm text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Harga Manual --}}
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700">
                            Harga per Satuan Dasar (Rp)
                        </label>

                        <input type="number"
                            step="0.01"
                            min="0"
                            wire:model="harga_bahan"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2"
                            placeholder="Contoh: 15000">

                        <p class="mt-1 text-xs text-gray-500">
                            Kosongkan jika harga belum diketahui.
                        </p>

                        @error('harga_bahan')
                            <span class="text-sm text-red-500">{{ $message }}</span>
                        @enderror
                    </div>

                    {{-- Tombol --}}
                    <div class="flex justify-end gap-3 border-t pt-4">

                        <button type="button"
                            wire:click="$set('showform', false)"
                            class="rounded-lg border px-4 py-2 text-gray-700 hover:bg-gray-100">
                            Batal
                        </button>

                        <button type="submit"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700 disabled:opacity-50">

                            <span wire:loading.remove>
                                {{ $bahanId ? 'Simpan Perubahan' : 'Simpan Bahan' }}
                            </span>

                            <span wire:loading>
                                Menyimpan...
                            </span>

                        </button>

                    </div>

                </form>
            </div>
        </div>

    @endif

</div>