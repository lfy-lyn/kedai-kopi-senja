export type StatusMenu = 'tersedia' | 'habis' | 'nonaktif' | 'tanpa_resep';
export type StatusPesanan = 'baru' | 'diproses' | 'selesai' | 'batal';
export type MetodePembayaran = 'tunai' | 'qris';

export interface Pengguna {
  id: number;
  no_hp: string | null;
  wajib_ubah_password: boolean;
}

export interface LoginRequest { no_hp: string; password: string }
export interface RegisterRequest { no_hp: string; password: string; password_confirmation: string }
export interface GantiPasswordRequest { password_lama: string; password_baru: string }
export interface ResponsToken { token: string; token_type: 'Bearer'; pengguna: Pengguna }
export interface ResponsPengguna { pengguna: Pengguna }
export interface ResponsPesan { message: string }
export interface ResponsGantiPassword { message: string; pengguna: Pengguna }

// Harga dapat dikirim sebagai angka atau string rupiah, bergantung Resource Laravel.
export type NilaiUang = number | string;
export interface MenuItem {
  id: number;
  nama: string;
  ukuran: string | null;
  kategori: string | null;
  harga: NilaiUang;
  status: StatusMenu;
  bisa_dipesan: boolean;
}
export interface ResponsDaftarMenu { data: MenuItem[] }
export interface ItemPesananRequest { menu_id: number; jumlah: number }
export interface BuatPesananRequest {
  nomor_meja: number;
  metode_pembayaran: MetodePembayaran;
  items: ItemPesananRequest[];
}
export interface ItemStruk {
  menu: string | null;
  ukuran: string | null;
  jumlah: number;
  harga: NilaiUang;
  subtotal: NilaiUang;
}
export interface StrukPesanan {
  id: number;
  nomor_meja: number;
  status: StatusPesanan;
  metode_pembayaran: MetodePembayaran;
  dibuat_pada: string | null;
  item: ItemStruk[];
  subtotal: NilaiUang;
  service_charge: NilaiUang;
  pajak: NilaiUang;
  total: NilaiUang;
}
export interface ResponsStruk { data: StrukPesanan }
export interface RingkasanPesanan {
  id: number;
  nomor_meja: number;
  status: StatusPesanan;
  metode_pembayaran: MetodePembayaran;
  total: NilaiUang;
  dibuat_pada: string | null;
}
export interface Paginasi<T> {
  data: T[];
  current_page: number;
  last_page: number;
  next_page_url: string | null;
}
export interface ResponsError { message?: string; errors?: Record<string, string[]>; kode?: string }
