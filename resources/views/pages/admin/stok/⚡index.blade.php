<?php

use App\Models\Bahan;
use App\Models\TransaksiStok;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    // Modal: null, masuk, atau penyesuaian
    public $showform = null;

    // Form properties
    public $tanggal_transaksi = '';
    public $bahan_id = '';
    public $jumlah = '';
    public $arah_transaksi = 'kurang';
    public $alasan = '';

    public function mount()
    {
        $this->tanggal_transaksi = now()->toDateString();
    }

    // Data bahan untuk dropdown
    #[Computed]
    public function bahans()
    {
        return Bahan::query()->orderBy('nama_bahan')->get();
    }

    // Riwayat transaksi stok
    #[Computed]
    public function transaksis()
    {
        return TransaksiStok::query()
            ->with(['bahan', 'user'])
            ->latest('tanggal_transaksi')
            ->latest('id')
            ->paginate(10);
    }

    // Buka modal
    public function openForm($jenis)
    {
        $this->resetForm();

        $this->showform = $jenis;
        $this->tanggal_transaksi = now()->toDateString();

        $this->resetValidation();
    }

    // Tutup modal
    public function closeForm()
    {
        $this->showform = null;
        $this->resetForm();
        $this->resetValidation();
    }

    // Form stok masuk
    public function simpanStokMasuk()
    {
        $this->validate([
            'tanggal_transaksi' => 'required|date',
            'bahan_id' => 'required|integer|exists:bahans,id',
            'jumlah' => 'required|numeric|min:0.01',
        ]);

        $this->catatTransaksi(jenis: 'masuk', arah: 'tambah', alasan: null);

        session()->flash('message', 'Stok berhasil ditambahkan.');

        $this->closeForm();
        $this->resetPage();
    }

    // Form penyesuaian stok (O3)
    public function simpanPenyesuaian()
    {
        $this->validate([
            'tanggal_transaksi' => 'required|date',
            'bahan_id' => 'required|integer|exists:bahans,id',
            'arah_transaksi' => 'required|in:tambah,kurang',
            'jumlah' => 'required|numeric|min:0.01',
            'alasan' => 'required|string|min:3|max:255',
        ]);

        $this->catatTransaksi(jenis: 'penyesuaian', arah: $this->arah_transaksi, alasan: $this->alasan);

        session()->flash('message', 'Penyesuaian stok berhasil dicatat.');

        $this->closeForm();
        $this->resetPage();
    }

    // Proses perubahan stok dan pencatatan riwayat
    private function catatTransaksi($jenis, $arah, $alasan)
    {
        DB::transaction(function () use ($jenis, $arah, $alasan) {
            // Kunci baris bahan selama transaksi berlangsung
            $bahan = Bahan::query()->lockForUpdate()->findOrFail($this->bahan_id);

            $jumlah = (float) $this->jumlah;
            $stokSekarang = (float) $bahan->stok;

            // Hitung stok setelah transaksi
            $stokBaru = $arah === 'tambah' ? $stokSekarang + $jumlah : $stokSekarang - $jumlah;

            // Stok tidak boleh negatif
            if ($stokBaru < 0) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok tidak mencukupi. Stok saat ini hanya {$bahan->stok} {$bahan->satuan_dasar}.",
                ]);
            }

            // Update saldo stok
            $bahan->update([
                'stok' => $stokBaru,
            ]);

            // Simpan riwayat transaksi
            TransaksiStok::create([
                'bahan_id' => $bahan->id,
                'user_id' => auth()->id(),
                'jenis_transaksi' => $jenis,
                'arah_transaksi' => $arah,
                'jumlah_transaksi' => $jumlah,
                'alasan' => $alasan,
                'tanggal_transaksi' => $this->tanggal_transaksi,
            ]);
        });
    }

    // Reset input form
    private function resetForm()
    {
        $this->reset(['bahan_id', 'jumlah', 'alasan']);

        $this->arah_transaksi = 'kurang';
        $this->tanggal_transaksi = now()->toDateString();
    }
};
?>

<div class="bg-white py-6 px-4 mx-auto max-w-7xl">

    {{-- Notifikasi --}}
    @if (session()->has('message'))
        <div class="mb-5 p-4 text-sm text-green-800 rounded-lg bg-green-50 border border-green-200">
            {{ session('message') }}
        </div>
    @endif

    {{-- Card utama --}}
    <div class="bg-white border border-gray-200 rounded-xl shadow-xs overflow-hidden">

        {{-- Header --}}
        <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-200">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Riwayat Transaksi Stok</h2>
                <p class="text-sm text-gray-500">
                    Daftar pencatatan stok masuk dan penyesuaian stok bahan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" wire:click="openForm('masuk')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white bg-amber-700 rounded-lg hover:bg-amber-800 cursor-pointer">
                    + Stok Masuk
                </button>

                <button type="button" wire:click="openForm('penyesuaian')"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-amber-800 bg-amber-50 border border-amber-300 rounded-lg hover:bg-amber-100 cursor-pointer">
                    Penyesuaian Stok
                </button>
            </div>
        </div>

        {{-- Tabel riwayat --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-700">
                <thead class="text-xs text-gray-600 uppercase bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5">Kode Bahan</th>
                        <th class="px-5 py-3.5">Nama Bahan</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5">Arah</th>
                        <th class="px-5 py-3.5">Jumlah</th>
                        <th class="px-5 py-3.5">Alasan</th>
                        <th class="px-5 py-3.5">Petugas</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200">
                    @forelse ($this->transaksis as $transaksi)
                        <tr class="bg-white hover:bg-gray-50">
                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-600">
                                {{ \Carbon\Carbon::parse($transaksi->tanggal_transaksi)->format('d/m/Y') }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs text-gray-600">
                                {{ $transaksi->bahan->kode_bahan }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-medium text-gray-900">
                                {{ $transaksi->bahan->nama_bahan }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($transaksi->jenis_transaksi === 'masuk')
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Masuk
                                    </span>
                                @else
                                    <span
                                        class="px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                        Penyesuaian
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($transaksi->arah_transaksi === 'tambah')
                                    <span class="text-xs font-semibold text-emerald-700">
                                        + Tambah
                                    </span>
                                @else
                                    <span class="text-xs font-semibold text-rose-600">
                                        - Kurang
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap font-semibold text-gray-900">
                                {{ number_format((float) $transaksi->jumlah_transaksi, 2, ',', '.') }}
                                {{ $transaksi->bahan->satuan_dasar }}
                            </td>

                            <td class="px-5 py-3.5 text-gray-600">
                                {{ $transaksi->alasan ?: '-' }}
                            </td>

                            <td class="px-5 py-3.5 whitespace-nowrap text-gray-700">
                                {{ $transaksi->user->name ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-500">
                                Belum ada transaksi stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($this->transaksis->hasPages())
            <div class="p-4 border-t border-gray-200">
                {{ $this->transaksis->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Stok Masuk --}}
    @if ($showform === 'masuk')
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4">
            <div class="bg-white rounded-xl border border-gray-200 shadow-lg w-full max-w-md overflow-hidden">

                <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Form Stok Masuk</h3>
                        <p class="text-xs text-gray-500">
                            Mencatat penambahan stok dari pembelian bahan.
                        </p>
                    </div>

                    <button type="button" wire:click="closeForm" class="text-gray-400 hover:text-gray-600 text-xl">
                        &times;
                    </button>
                </div>

                <form wire:submit="simpanStokMasuk" class="p-5 space-y-4">

                    {{-- Tanggal --}}
                    <div>
                        <label class="block mb-1.5 text-sm font-medium text-gray-900">
                            Tanggal Transaksi
                        </label>
                        <input type="date" wire:model="tanggal_transaksi"
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5">

                        @error('tanggal_transaksi')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Bahan --}}
                    <div>
                        <label class="block mb-1.5 text-sm font-medium text-gray-900">
                            Bahan
                        </label>
                        <select wire:model="bahan_id"
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5">
                            <option value="">Pilih bahan</option>

                            @foreach ($this->bahans as $bahan)
                                <option value="{{ $bahan->id }}">
                                    {{ $bahan->kode_bahan }} - {{ $bahan->nama_bahan }}
                                    ({{ $bahan->satuan_dasar }})
                                </option>
                            @endforeach
                        </select>

                        @error('bahan_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Jumlah --}}
                    <div>
                        <label class="block mb-1.5 text-sm font-medium text-gray-900">
                            Jumlah
                        </label>
                        <input type="number" wire:model="jumlah" min="0.01" step="0.01"
                            placeholder="Contoh: 5000"
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5">

                        @error('jumlah')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-gray-100">
                        <button type="button" wire:click="closeForm"
                            class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                            Batal
                        </button>

                        <button type="submit" wire:loading.attr="disabled"
                            class="px-4 py-2 text-sm font-medium text-white bg-amber-700 rounded-lg hover:bg-amber-800 disabled:opacity-50">
                            <span wire:loading.remove wire:target="simpanStokMasuk">
                                Simpan Stok Masuk
                            </span>
                            <span wire:loading wire:target="simpanStokMasuk">
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Penyesuaian Stok --}}
    @if ($showform === 'penyesuaian')
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4">
            <div class="bg-white rounded-xl border border-gray-200 shadow-lg w-full max-w-md overflow-hidden">

                <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Form Penyesuaian Stok</h3>
                        <p class="text-xs text-gray-500">
                            Untuk bahan rusak atau penyesuaian hasil stok opname.
                        </p>
                    </div>

                    <button type="button" wire:click="closeForm" class="text-gray-400 hover:text-gray-600 text-xl">
                        &times;
                    </button>
                </div>

                <form wire:submit="simpanPenyesuaian" class="p-5 space-y-4">

                    {{-- Tanggal --}}
                    <div>
                        <label class="block mb-1.5 text-sm font-medium text-gray-900">
                            Tanggal Transaksi
                        </label>
                        <input type="date" wire:model="tanggal_transaksi"
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5">

                        @error('tanggal_transaksi')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Bahan --}}
                    <div>
                        <label class="block mb-1.5 text-sm font-medium text-gray-900">
                            Bahan
                        </label>
                        <select wire:model="bahan_id"
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5">
                            <option value="">Pilih bahan</option>

                            @foreach ($this->bahans as $bahan)
                                <option value="{{ $bahan->id }}">
                                    {{ $bahan->kode_bahan }} - {{ $bahan->nama_bahan }}
                                    ({{ $bahan->satuan_dasar }})
                                </option>
                            @endforeach
                        </select>

                        @error('bahan_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Arah dan jumlah --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block mb-1.5 text-sm font-medium text-gray-900">
                                Arah Penyesuaian
                            </label>
                            <select wire:model="arah_transaksi"
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5">
                                <option value="kurang">Kurang (-)</option>
                                <option value="tambah">Tambah (+)</option>
                            </select>

                            @error('arah_transaksi')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block mb-1.5 text-sm font-medium text-gray-900">
                                Jumlah
                            </label>
                            <input type="number" wire:model="jumlah" min="0.01" step="0.01"
                                placeholder="Contoh: 200"
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5">

                            @error('jumlah')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Alasan --}}
                    <div>
                        <label class="block mb-1.5 text-sm font-medium text-gray-900">
                            Alasan <span class="text-rose-600">*</span>
                        </label>
                        <textarea wire:model="alasan" rows="2" placeholder="Contoh: Kemasan rusak / Selisih hasil opname"
                            class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5"></textarea>

                        @error('alasan')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-gray-100">
                        <button type="button" wire:click="closeForm"
                            class="px-4 py-2 text-sm font-medium text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                            Batal
                        </button>

                        <button type="submit" wire:loading.attr="disabled"
                            class="px-4 py-2 text-sm font-medium text-white bg-amber-700 rounded-lg hover:bg-amber-800 disabled:opacity-50">
                            <span wire:loading.remove wire:target="simpanPenyesuaian">
                                Simpan Penyesuaian
                            </span>
                            <span wire:loading wire:target="simpanPenyesuaian">
                                Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
