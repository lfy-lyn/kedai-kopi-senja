<?php

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    public string $search = '';

    // Password sementara ditampilkan SEKALI setelah reset, lalu dihapus saat ditutup.
    // Hanya diisi dari server, tidak boleh diubah dari browser.
    #[Locked]
    public ?string $passwordSementara = null;

    #[Locked]
    public ?string $namaTereset = null;

    // Kasir mencari pelanggan lewat nomor HP. Hanya akun ber-role pelanggan yang bisa ditemukan.
    // Daftar tidak ditampilkan sebelum ada pencarian, agar nomor HP pelanggan tidak terbuka semua.
    #[Computed]
    public function pelanggans()
    {
        $kata = trim($this->search);

        if (strlen($kata) < 4) {
            return collect();
        }

        return User::query()
            ->select('id', 'ISI_NAMA_KOLOM', 'no_hp', 'wajib_ubah_password')
            ->where('role', 'pelanggan')
            ->where('no_hp', 'like', '%' . $kata . '%')
            ->orderBy('ISI_NAMA_KOLOM')
            ->limit(10)
            ->get();
    }

    public function resetPassword(int $id): void
    {
        // Peran dicek di setiap aksi, bukan hanya saat halaman dibuka
        abort_unless(auth()->user()->role === 'kasir', 403, 'Hanya Kasir yang boleh mereset password pelanggan.');

        // where role = pelanggan: Kasir tidak bisa mereset akun Kasir/Manajer lewat manipulasi ID
        $pelanggan = User::where('role', 'pelanggan')->findOrFail($id);

        // Password acak 8 karakter (memenuhi minimal 8). Huruf yang mudah tertukar dibuang.
        $sementara = Str::upper(Str::random(4)) . random_int(1000, 9999);

        // forceFill: tidak bergantung pada $fillable. Password di-hash otomatis oleh cast 'hashed'.
        $pelanggan->forceFill([
            'password' => $sementara,
            'wajib_ubah_password' => true,
        ])->save();

        $this->passwordSementara = $sementara;
        $this->namaTereset = $pelanggan->ISI_NAMA_KOLOM;

        unset($this->pelanggans);
    }

    public function tutupHasil(): void
    {
        $this->reset(['passwordSementara', 'namaTereset']);
    }
};
?>

<div class="mx-auto max-w-4xl space-y-5">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Reset Password Pelanggan</h1>
        <p class="mt-1 text-sm text-gray-500">
            Untuk pelanggan yang lupa password. Pelanggan wajib menggantinya saat login berikutnya.
        </p>
    </div>

    {{-- Hasil reset (tampil sekali) --}}
    @if ($passwordSementara)
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-5">
            <p class="text-sm text-amber-900">
                Password sementara untuk <span class="font-semibold">{{ $namaTereset }}</span>:
            </p>

            <p class="mt-2 inline-block rounded-lg border border-amber-300 bg-white px-4 py-2 font-mono text-xl font-bold tracking-widest text-gray-900">
                {{ $passwordSementara }}
            </p>

            <p class="mt-3 text-xs text-amber-800">
                Berikan ke pelanggan secara langsung. Password ini tidak akan ditampilkan lagi setelah ditutup.
            </p>

            <button type="button" wire:click="tutupHasil"
                class="mt-4 rounded-lg border border-amber-400 px-4 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100">
                Sudah Dicatat, Tutup
            </button>
        </div>
    @endif

    {{-- Cari pelanggan --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4">
        <label class="mb-1.5 block text-xs font-medium text-gray-600">Nomor HP Pelanggan</label>
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Ketik minimal 4 digit nomor HP..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-amber-600 focus:ring-amber-600">
    </div>

    {{-- Daftar pelanggan --}}
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <table class="w-full text-sm text-left text-gray-700">
            <thead class="text-xs text-gray-600 uppercase bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-5 py-3.5">Pelanggan</th>
                    <th class="px-5 py-3.5">No. HP</th>
                    <th class="px-5 py-3.5">Keterangan</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200">
                @forelse ($this->pelanggans as $pelanggan)
                    <tr wire:key="pelanggan-{{ $pelanggan->id }}" class="bg-white hover:bg-gray-50">
                        <td class="px-5 py-3.5 font-medium text-gray-900">{{ $pelanggan->ISI_NAMA_KOLOM }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-gray-600">{{ $pelanggan->no_hp }}</td>
                        <td class="px-5 py-3.5">
                            @if ($pelanggan->wajib_ubah_password)
                                <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">
                                    Menunggu ganti password
                                </span>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <button type="button" wire:click="resetPassword({{ $pelanggan->id }})"
                                wire:confirm="Reset password {{ $pelanggan->ISI_NAMA_KOLOM }}? Password lama tidak akan berlaku lagi."
                                class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800 hover:bg-amber-100">
                                Reset Password
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center text-gray-500">
                            @if (strlen(trim($search)) < 4)
                                Ketik minimal 4 digit nomor HP untuk mencari pelanggan.
                            @else
                                Pelanggan dengan nomor tersebut tidak ditemukan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>