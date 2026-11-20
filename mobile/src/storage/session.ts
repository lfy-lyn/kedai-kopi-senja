import { Preferences } from '@capacitor/preferences';

const KUNCI_TOKEN = 'token';
const KUNCI_ALAMAT = 'alamat_server';

export const ALAMAT_BAWAAN: string = import.meta.env.VITE_API_BASE_URL ?? '';

export async function ambilToken(): Promise<string | null> {
  const { value } = await Preferences.get({ key: KUNCI_TOKEN });
  return value;
}

export async function simpanToken(token: string): Promise<void> {
  await Preferences.set({ key: KUNCI_TOKEN, value: token });
}

export async function hapusToken(): Promise<void> {
  await Preferences.remove({ key: KUNCI_TOKEN });
}

// Menghapus spasi, garis miring di akhir, dan akhiran /api yang sering terketik
export function rapikanAlamat(alamat: string): string {
  return alamat
    .trim()
    .replace(/\/+$/, '')
    .replace(/\/api$/i, '');
}

export function alamatSah(alamat: string): boolean {
  try {
    const url = new URL(alamat);
    return (url.protocol === 'http:' || url.protocol === 'https:') && url.hostname !== '';
  } catch {
    return false;
  }
}

export async function ambilAlamat(): Promise<string> {
  const { value } = await Preferences.get({ key: KUNCI_ALAMAT });
  return value ?? ALAMAT_BAWAAN;
}

export async function simpanAlamat(alamat: string): Promise<void> {
  await Preferences.set({ key: KUNCI_ALAMAT, value: alamat });
}

export async function hapusAlamat(): Promise<void> {
  await Preferences.remove({ key: KUNCI_ALAMAT });
}