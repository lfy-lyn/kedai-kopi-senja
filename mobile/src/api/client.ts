import { ambilAlamat, ambilToken } from '../storage/session';
import type { ResponsError } from '../types/api';

const BATAS_WAKTU_MS = 15000;

export class ApiError extends Error {
  readonly jenis: 'jaringan' | 'http';
  readonly status: number;
  readonly errors: Record<string, string[]>;
  readonly kode?: string;

  constructor(
    jenis: 'jaringan' | 'http',
    status: number,
    pesan: string,
    errors: Record<string, string[]> = {},
    kode?: string,
  ) {
    super(pesan);
    this.name = 'ApiError';
    this.jenis = jenis;
    this.status = status;
    this.errors = errors;
    this.kode = kode;
  }
}

interface Penangan {
  sesiBerakhir: () => void;
  wajibGantiPassword: () => void;
}

let penangan: Penangan | null = null;

// Didaftarkan oleh AuthContext agar 401 dan WAJIB_GANTI_PASSWORD ditangani di satu tempat
export function aturPenangan(baru: Penangan | null): void {
  penangan = baru;
}

interface Opsi {
  body?: unknown;
  butuhToken?: boolean;
}

const tunggu = (ms: number) =>
  new Promise<never>((_, tolak) => setTimeout(() => tolak(new Error('Waktu habis')), ms));

function bacaJson(teks: string): unknown {
  try {
    return JSON.parse(teks);
  } catch {
    return null;
  }
}

function sebagaiError(isi: unknown): ResponsError {
  return typeof isi === 'object' && isi !== null ? (isi as ResponsError) : {};
}

function susunPesan(status: number, isi: ResponsError, butuhToken: boolean): string {
  if (status === 401 && butuhToken) return 'Sesi berakhir. Silakan login kembali.';
  if (status === 422) {
    const pertama = Object.values(isi.errors ?? {})[0]?.[0];
    return pertama ?? isi.message ?? 'Data yang dikirim tidak valid.';
  }
  if (status === 429) return 'Terlalu banyak percobaan. Coba lagi sebentar.';
  if (status >= 500) return 'Terjadi gangguan pada server. Coba lagi nanti.';
  return isi.message ?? `Permintaan gagal (${status}).`;
}

export async function request<T>(
  metode: 'GET' | 'POST',
  path: string,
  opsi: Opsi = {},
): Promise<T> {
  const butuhToken = opsi.butuhToken ?? true;
  const alamat = await ambilAlamat();

  if (alamat === '') {
    throw new ApiError('jaringan', 0, 'Alamat server belum diisi.');
  }

  const header: Record<string, string> = { Accept: 'application/json' };
  if (opsi.body !== undefined) header['Content-Type'] = 'application/json';

  if (butuhToken) {
    const token = await ambilToken();
    if (token) header.Authorization = `Bearer ${token}`;
  }

  let respons: Response;
  try {
    respons = await Promise.race([
      fetch(`${alamat}/api${path}`, {
        method: metode,
        headers: header,
        body: opsi.body !== undefined ? JSON.stringify(opsi.body) : undefined,
      }),
      tunggu(BATAS_WAKTU_MS),
    ]);
  } catch {
    throw new ApiError(
      'jaringan',
      0,
      'Tidak dapat terhubung ke server. Periksa koneksi dan alamat server.',
    );
  }

  const isi = bacaJson(await respons.text());
  if (respons.ok) return isi as T;

  const galat = sebagaiError(isi);

  if (butuhToken) {
    if (respons.status === 401) penangan?.sesiBerakhir();
    else if (respons.status === 403 && galat.kode === 'WAJIB_GANTI_PASSWORD') {
      penangan?.wajibGantiPassword();
    }
  }

  throw new ApiError(
    'http',
    respons.status,
    susunPesan(respons.status, galat, butuhToken),
    galat.errors ?? {},
    galat.kode,
  );
}

export const api = {
  get: <T>(path: string) => request<T>('GET', path),
  post: <T>(path: string, body?: unknown, butuhToken = true) =>
    request<T>('POST', path, { body, butuhToken }),
};

// Semua pesan galat dalam satu daftar, untuk ditampilkan di layar
export function daftarPesan(galat: unknown): string[] {
  if (!(galat instanceof ApiError)) return ['Terjadi kesalahan tak terduga.'];

  const dariServer = Object.values(galat.errors).flat();
  return dariServer.length > 0 ? dariServer : [galat.message];
}