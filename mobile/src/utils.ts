import type { NilaiUang, StatusPesanan } from './types/api';

export function angkaUang(nilai: NilaiUang): number {
  if (typeof nilai === 'number') return nilai;
  const angka = Number(nilai.replace(/[^\d,-]/g, '').replace(/\./g, '').replace(',', '.'));
  return Number.isFinite(angka) ? angka : 0;
}
export function rupiah(nilai: NilaiUang): string {
  if (typeof nilai === 'string' && /Rp|IDR/i.test(nilai)) return nilai;
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(angkaUang(nilai));
}
export function labelStatus(status: StatusPesanan): string {
  return ({ baru: 'Menunggu', diproses: 'Diproses', selesai: 'Selesai', batal: 'Dibatalkan' })[status];
}
export function tanggal(waktu: string | null): string {
  if (!waktu) return '-';
  const date = new Date(waktu);
  return Number.isNaN(date.getTime()) ? waktu : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}
