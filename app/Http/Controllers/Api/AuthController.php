<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\NomorHp;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'no_hp' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $noHp = NomorHp::normalisasi($request->input('no_hp'));

        if ($noHp === null) {
            throw ValidationException::withMessages([
                'no_hp' => 'Nomor HP hanya boleh berisi angka (10 sampai 15 digit).',
            ]);
        }

        try {
            // Role diisi tetap oleh server, bukan dari input pengguna. Password di-hash cast.
            $user = User::create([
                'role' => 'pelanggan',
                'no_hp' => $noHp,
                'password' => $request->input('password'),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'no_hp' => 'Nomor HP sudah terdaftar.',
            ]);
        }

        return $this->jawabanToken($user, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'no_hp' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $noHp = NomorHp::normalisasi($request->input('no_hp'));
        $user = $noHp !== null ? User::where('no_hp', $noHp)->first() : null;

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return response()->json(['message' => 'Nomor HP atau password salah.'], 401);
        }

        // Kasir dan Manajer memakai web, bukan APK.
        if ($user->role !== 'pelanggan') {
            return response()->json(['message' => 'Akun ini tidak memiliki akses ke aplikasi mobile.'], 403);
        }

        return $this->jawabanToken($user, 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil logout.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['pengguna' => $this->dataPengguna($request->user())]);
    }

    public function gantiPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $user = $request->user();

        if (! Hash::check($data['password_lama'], $user->password)) {
            throw ValidationException::withMessages([
                'password_lama' => 'Password lama tidak sesuai.',
            ]);
        }

        $user->forceFill([
            'password' => $data['password_baru'],
            'wajib_ubah_password' => false,
        ])->save();

        // Perangkat lain dikeluarkan; token yang sedang dipakai tetap berlaku.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->json([
            'message' => 'Password berhasil diganti.',
            'pengguna' => $this->dataPengguna($user->fresh()),
        ]);
    }

    private function jawabanToken(User $user, int $status): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('apk')->plainTextToken,
            'token_type' => 'Bearer',
            'pengguna' => $this->dataPengguna($user),
        ], $status);
    }

    /** @return array{id:int,no_hp:?string,wajib_ubah_password:bool} */
    private function dataPengguna(User $user): array
    {
        return [
            'id' => $user->id,
            'no_hp' => $user->no_hp,
            'wajib_ubah_password' => (bool) $user->wajib_ubah_password,
        ];
    }
}