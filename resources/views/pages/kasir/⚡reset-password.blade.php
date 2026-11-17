<?php

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component {
    public string $no_hp = '';
    public ?User $pelanggan = null;
    public ?string $password_sementara = null;

    public function cariPelanggan()
    {
        $this->validate([
            'no_hp' => 'required|string|max:15',
        ]);

        $this->reset(['pelanggan', 'password_sementara']);

        $this->pelanggan = User::query()->where('no_hp', $this->no_hp)->where('role', 'pelanggan')->first();

        if (!$this->pelanggan) {
            $this->addError('no_hp', 'Pelanggan tidak ditemukan.');
        }
    }

    public function resetPassword()
    {
        if (!$this->pelanggan) {
            return;
        }

        $password = Str::password(12);

        $this->pelanggan->update([
            'password' => $password,
            'wajib_ubah_password' => true,
        ]);

        $this->password_sementara = $password;
    }
};
?>

<div>
    <h1>Reset Password Pelanggan</h1>

    <form wire:submit="cariPelanggan">
        <label>Nomor HP Pelanggan</label>

        <input type="text" wire:model="no_hp" placeholder="Masukkan nomor HP">

        @error('no_hp')
            <p>{{ $message }}</p>
        @enderror

        <button type="submit">Cari Pelanggan</button>
    </form>

    @if ($pelanggan)
        <hr>

        <p>Nomor HP: {{ $pelanggan->no_hp }}</p>

        <button type="button" wire:click="resetPassword" wire:confirm="Yakin ingin mereset password pelanggan ini?">
            Reset Password
        </button>
    @endif

    @if ($password_sementara)
        <div>
            <h3>Password Berhasil Direset</h3>

            <p>Password sementara:</p>

            <strong>{{ $password_sementara }}</strong>

            <p>
                Berikan password ini kepada pelanggan.
                Pelanggan wajib mengganti password saat login berikutnya.
            </p>
        </div>
    @endif
</div>
