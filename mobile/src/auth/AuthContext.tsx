import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';

import { api, aturPenangan } from '../api/client';
import { ambilToken, hapusToken, simpanToken } from '../storage/session';
import type { Pengguna, ResponsPengguna, ResponsToken } from '../types/api';

interface AuthContextValue {
  pengguna: Pengguna | null;
  memuat: boolean;
  masuk: (no_hp: string, password: string) => Promise<Pengguna>;
  daftar: (no_hp: string, password: string) => Promise<void>;
  keluar: () => Promise<void>;
  perbaruiPengguna: (pengguna: Pengguna) => void;
  gantiPassword: (password_lama: string, password_baru: string) => Promise<void>;
}
const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [pengguna, setPengguna] = useState<Pengguna | null>(null);
  const [memuat, setMemuat] = useState(true);
  const keluar = useCallback(async () => {
    try { await api.post('/logout'); } catch { /* Token tetap dihapus secara lokal. */ }
    await hapusToken();
    setPengguna(null);
  }, []);

  useEffect(() => {
    aturPenangan({ sesiBerakhir: () => { void hapusToken().then(() => setPengguna(null)); }, wajibGantiPassword: () => {
      setPengguna((sebelumnya) => sebelumnya ? { ...sebelumnya, wajib_ubah_password: true } : sebelumnya);
    } });
    let aktif = true;
    void (async () => {
      try {
        const token = await ambilToken();
        if (token) {
          const hasil = await api.get<ResponsPengguna>('/me');
          if (aktif) setPengguna(hasil.pengguna);
        }
      } catch { await hapusToken(); }
      finally { if (aktif) setMemuat(false); }
    })();
    return () => { aktif = false; aturPenangan(null); };
  }, []);

  const masuk = useCallback(async (no_hp: string, password: string) => {
    const hasil = await api.post<ResponsToken>('/login', { no_hp, password }, false);
    await simpanToken(hasil.token);
    setPengguna(hasil.pengguna);
    return hasil.pengguna;
  }, []);
  const daftar = useCallback(async (no_hp: string, password: string) => {
    const hasil = await api.post<ResponsToken>('/register', { no_hp, password, password_confirmation: password }, false);
    await simpanToken(hasil.token);
    setPengguna(hasil.pengguna);
  }, []);
  const gantiPassword = useCallback(async (password_lama: string, password_baru: string) => {
    const hasil = await api.post<{ pengguna: Pengguna }>('/password', { password_lama, password_baru });
    setPengguna(hasil.pengguna);
  }, []);
  const value = useMemo(() => ({ pengguna, memuat, masuk, daftar, keluar, perbaruiPengguna: setPengguna, gantiPassword }), [pengguna, memuat, masuk, daftar, keluar, gantiPassword]);
  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) throw new Error('useAuth harus digunakan di dalam AuthProvider.');
  return context;
}
