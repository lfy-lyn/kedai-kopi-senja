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
    <h1>Ganti Password</h1>

    @if (session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <form wire:submit="changePassword">
        <div>
            <label>Password Lama</label>
            <input type="password" wire:model="password_lama">
            @error('password_lama')
                <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label>Password Baru</label>
            <input type="password" wire:model="password_baru">
            @error('password_baru')
                <span>{{ $message }}</span>
            @enderror
        </div>

        <div>
            <label>Konfirmasi Password Baru</label>
            <input type="password" wire:model="password_baru_confirmation">
        </div>

        <button type="submit">Simpan Password</button>
    </form>
</div>
