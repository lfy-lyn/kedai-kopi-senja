<?php

use Livewire\Component;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

new class extends Component {
    public string $password_lama = '';
    public string $password_baru = '';
    public string $password_baru_confirmation = '';

    public function changePassword()
    {
        $this->validate([
            'password_lama' => 'required|string',
            'password_baru' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $user = auth()->user();

        if (!Hash::check($this->password_lama, $user->password)) {
            $this->addError('password_lama', 'Password lama tidak sesuai.');
            return;
        }

        $user->update([
            'password' => $this->password_baru,
            'wajib_ubah_password' => false,
        ]);

        $this->reset(['password_lama', 'password_baru', 'password_baru_confirmation']);

        session()->flash('success', 'Password berhasil diperbarui.');
    }
};
?>

<div>
    <div class="mx-auto max-w-3xl space-y-6">

        {{-- Header --}}
        <div>
            <div class="flex items-center gap-2 text-sm text-amber-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 15v2m-6 4h12a2 2 0 002-2v-7a2 2 0 00-2-2H6a2 2 0 00-2 2v7a2 2 0 002 2zm10-11V7a4 4 0 00-8 0v4h8z" />
                </svg>
                Pengaturan Akun
            </div>

            <h1 class="mt-2 text-2xl font-bold tracking-tight text-gray-900">
                Ganti Password
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Perbarui password akun untuk menjaga keamanan akses Anda.
            </p>
        </div>

        {{-- Notifikasi sukses --}}
        @if (session('success'))
            <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <p class="text-sm font-medium text-emerald-800">
                    {{ session('success') }}
                </p>
            </div>
        @endif

        {{-- Form --}}
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

            <div class="border-b border-gray-100 px-6 py-5 sm:px-8">
                <h2 class="font-semibold text-gray-900">Informasi Password</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Masukkan password lama dan password baru Anda.
                </p>
            </div>

            <form wire:submit="changePassword" class="space-y-5 px-6 py-6 sm:px-8">

                {{-- Password Lama --}}
                <div>
                    <label for="password_lama" class="mb-2 block text-sm font-medium text-gray-700">
                        Password Lama
                    </label>

                    <input type="password" id="password_lama" wire:model="password_lama" autocomplete="current-password"
                        placeholder="Masukkan password lama"
                        class="block w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10">

                    @error('password_lama')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password Baru --}}
                <div>
                    <label for="password_baru" class="mb-2 block text-sm font-medium text-gray-700">
                        Password Baru
                    </label>

                    <input type="password" id="password_baru" wire:model="password_baru" autocomplete="new-password"
                        placeholder="Masukkan password baru"
                        class="block w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10">

                    @error('password_baru')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror

                    <p class="mt-1.5 text-xs text-gray-400">
                        Gunakan minimal 8 karakter.
                    </p>
                </div>

                {{-- Konfirmasi Password --}}
                <div>
                    <label for="password_baru_confirmation" class="mb-2 block text-sm font-medium text-gray-700">
                        Konfirmasi Password Baru
                    </label>

                    <input type="password" id="password_baru_confirmation" wire:model="password_baru_confirmation"
                        autocomplete="new-password" placeholder="Ulangi password baru"
                        class="block w-full rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10">

                    @error('password_baru_confirmation')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Info --}}
                <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M12 3a9 9 0 100 18 9 9 0 000-18z" />
                    </svg>

                    <p class="text-sm leading-relaxed text-amber-900">
                        Pastikan password baru mudah Anda ingat dan tidak digunakan
                        pada akun lain.
                    </p>
                </div>

                {{-- Tombol --}}
                <div class="flex justify-end border-t border-gray-100 pt-5">
                    <button type="submit" wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-amber-800 focus:outline-none focus:ring-4 focus:ring-amber-500/20 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="changePassword">
                            Simpan Password
                        </span>

                        <span wire:loading wire:target="changePassword">
                            Menyimpan...
                        </span>
                    </button>
                </div>

            </form>
        </div>
    </div>
