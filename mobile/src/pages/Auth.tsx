import {
  IonButton,
  IonContent,
  IonInput,
  IonPage,
  IonSegment,
  IonSegmentButton,
  IonText,
  IonLabel,
  useIonToast,
} from '@ionic/react';
import { useEffect, useState } from 'react';

import { ApiError, daftarPesan, request } from '../api/client';
import { useAuth } from '../auth/AuthContext';
import { ALAMAT_BAWAAN, alamatSah, ambilAlamat, hapusAlamat, rapikanAlamat, simpanAlamat } from '../storage/session';

type ModeAuth = 'masuk' | 'daftar';
type Tampilan = 'auth' | 'server';

type HasilKoneksi =
  { jenis: 'belum' } | { jenis: 'memuat' } | { jenis: 'terjangkau'; ms: number } | { jenis: 'gagal'; pesan: string };

const Auth: React.FC = () => {
  const { masuk, daftar } = useAuth();

  const [mode, setMode] = useState<ModeAuth>('masuk');
  const [tampilan, setTampilan] = useState<Tampilan>('auth');

  const [noHp, setNoHp] = useState('');
  const [password, setPassword] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');

  const [alamat, setAlamat] = useState('');
  const [galatInput, setGalatInput] = useState<string | null>(null);
  const [hasilKoneksi, setHasilKoneksi] = useState<HasilKoneksi>({
    jenis: 'belum',
  });

  const [memuat, setMemuat] = useState(false);
  const [toast] = useIonToast();

  // Memuat alamat server saat halaman Auth dibuka.
  useEffect(() => {
    void ambilAlamat().then(setAlamat);
  }, []);

  const bukaPengaturanServer = async () => {
    const alamatTersimpan = await ambilAlamat();

    setAlamat(alamatTersimpan);
    setGalatInput(null);
    setHasilKoneksi({ jenis: 'belum' });
    setTampilan('server');
  };

  const kembaliKeAuth = () => {
    setTampilan('auth');
    setGalatInput(null);
    setHasilKoneksi({ jenis: 'belum' });
  };

  const ujiKoneksi = async () => {
    const mulai = Date.now();

    setHasilKoneksi({ jenis: 'memuat' });

    try {
      await request('GET', '/me', { butuhToken: false });

      setHasilKoneksi({
        jenis: 'terjangkau',
        ms: Date.now() - mulai,
      });
    } catch (error) {
      if (error instanceof ApiError && error.jenis === 'http') {
        setHasilKoneksi(
          error.status === 401
            ? {
                jenis: 'terjangkau',
                ms: Date.now() - mulai,
              }
            : {
                jenis: 'gagal',
                pesan: `Server menjawab dengan status ${error.status}.`,
              },
        );

        return;
      }

      setHasilKoneksi({
        jenis: 'gagal',
        pesan: error instanceof Error ? error.message : 'Gagal terhubung ke server.',
      });
    }
  };

  const simpanDanUji = async () => {
    const alamatBersih = rapikanAlamat(alamat);

    if (!alamatSah(alamatBersih)) {
      setGalatInput('Alamat harus diawali http:// atau https://. Contoh: http://192.168.1.10:8000');
      return;
    }

    setGalatInput(null);
    setAlamat(alamatBersih);
    setMemuat(true);

    try {
      await simpanAlamat(alamatBersih);

      await toast({
        message: 'Alamat server berhasil disimpan.',
        color: 'success',
        duration: 1500,
      });

      await ujiKoneksi();
    } catch (error) {
      setHasilKoneksi({
        jenis: 'gagal',
        pesan: error instanceof Error ? error.message : 'Gagal menyimpan alamat server.',
      });
    } finally {
      setMemuat(false);
    }
  };

  const pakaiAlamatBawaan = async () => {
    setMemuat(true);

    try {
      await hapusAlamat();

      setAlamat(ALAMAT_BAWAAN);
      setGalatInput(null);
      setHasilKoneksi({ jenis: 'belum' });

      await toast({
        message: 'Alamat bawaan berhasil digunakan.',
        color: 'success',
        duration: 1500,
      });
    } catch (error) {
      await toast({
        message: error instanceof Error ? error.message : 'Gagal menggunakan alamat bawaan.',
        color: 'danger',
        duration: 2500,
      });
    } finally {
      setMemuat(false);
    }
  };

  const kirim = async () => {
    if (!/^\d{10,15}$/.test(noHp)) {
      await toast({
        message: 'Nomor HP harus terdiri dari 10–15 angka.',
        color: 'warning',
        duration: 2500,
      });
      return;
    }

    if (password.length < 8) {
      await toast({
        message: 'Password minimal 8 karakter.',
        color: 'warning',
        duration: 2500,
      });
      return;
    }

    if (mode === 'daftar' && password !== konfirmasi) {
      await toast({
        message: 'Konfirmasi password tidak sama.',
        color: 'warning',
        duration: 2500,
      });
      return;
    }

    setMemuat(true);

    try {
      if (mode === 'masuk') {
        await masuk(noHp, password);
      } else {
        await daftar(noHp, password);
      }
    } catch (error) {
      for (const pesan of daftarPesan(error)) {
        await toast({
          message: pesan,
          color: 'danger',
          duration: 3000,
        });
      }
    } finally {
      setMemuat(false);
    }
  };

  return (
    <IonPage>
      <IonContent className="auth-content ion-padding">
        <div className="auth-wrap">
          <div className="brand-mark">KS</div>
          <p className="eyebrow">KEDAI KOPI SENJA</p>

          {tampilan === 'auth' ? (
            <>
              <h1>{mode === 'masuk' ? 'Selamat datang.' : 'Buat akun pelanggan.'}</h1>

              <p className="muted">
                {mode === 'masuk' ? 'Masuk untuk mulai memesan favoritmu.' : 'Daftar menggunakan nomor HP aktif.'}
              </p>

              <IonSegment value={mode} onIonChange={(e) => setMode(e.detail.value as ModeAuth)}>
                <IonSegmentButton value="masuk">
                  <IonLabel>Masuk</IonLabel>
                </IonSegmentButton>

                <IonSegmentButton value="daftar">
                  <IonLabel>Daftar</IonLabel>
                </IonSegmentButton>
              </IonSegment>

              <div className="form-stack">
                <IonInput
                  label="Nomor HP"
                  labelPlacement="stacked"
                  fill="outline"
                  type="tel"
                  inputmode="numeric"
                  autocomplete="tel"
                  placeholder="08xxxxxxxxxx"
                  value={noHp}
                  onIonInput={(e) => setNoHp(String(e.detail.value ?? '').replace(/\D/g, ''))}
                />

                <IonInput
                  label="Password"
                  labelPlacement="stacked"
                  fill="outline"
                  type="password"
                  autocomplete={mode === 'masuk' ? 'current-password' : 'new-password'}
                  value={password}
                  onIonInput={(e) => setPassword(String(e.detail.value ?? ''))}
                />

                {mode === 'daftar' && (
                  <IonInput
                    label="Ulangi password"
                    labelPlacement="stacked"
                    fill="outline"
                    type="password"
                    autocomplete="new-password"
                    value={konfirmasi}
                    onIonInput={(e) => setKonfirmasi(String(e.detail.value ?? ''))}
                  />
                )}

                <IonButton expand="block" onClick={() => void kirim()} disabled={memuat}>
                  {memuat ? 'Memproses...' : mode === 'masuk' ? 'Masuk' : 'Daftar akun'}
                </IonButton>
              </div>

              <IonButton expand="block" fill="clear" color="medium" onClick={() => void bukaPengaturanServer()}>
                Pengaturan alamat server
              </IonButton>

              <IonText color="medium">
                <p className="auth-foot">
                  Dengan melanjutkan, kamu menyetujui penggunaan akun untuk pemesanan di Kedai Kopi Senja.
                </p>
              </IonText>
            </>
          ) : (
            <>
              <h1>Pengaturan server.</h1>

              <p className="muted">Atur alamat backend yang digunakan aplikasi.</p>

              <div className="form-stack">
                <IonInput
                  label="Alamat server"
                  labelPlacement="stacked"
                  fill="outline"
                  type="url"
                  autocapitalize="off"
                  placeholder="http://192.168.1.10:8000"
                  value={alamat}
                  onIonInput={(e) => {
                    setAlamat(String(e.detail.value ?? ''));
                    setHasilKoneksi({ jenis: 'belum' });
                  }}
                />

                {galatInput && (
                  <IonText color="danger">
                    <p>{galatInput}</p>
                  </IonText>
                )}

                <IonText color="medium">
                  <p>Alamat bawaan: {ALAMAT_BAWAAN || '(belum dikonfigurasi)'}</p>
                </IonText>

                <IonButton
                  expand="block"
                  onClick={() => void simpanDanUji()}
                  disabled={memuat || hasilKoneksi.jenis === 'memuat'}
                >
                  {hasilKoneksi.jenis === 'memuat' ? 'Menguji koneksi...' : 'Simpan dan tes koneksi'}
                </IonButton>

                <IonButton expand="block" fill="outline" onClick={() => void pakaiAlamatBawaan()} disabled={memuat}>
                  Pakai alamat bawaan
                </IonButton>

                {hasilKoneksi.jenis === 'terjangkau' && (
                  <IonText color="success">
                    <p>Server terjangkau ({hasilKoneksi.ms} ms).</p>
                  </IonText>
                )}

                {hasilKoneksi.jenis === 'gagal' && (
                  <IonText color="danger">
                    <p>{hasilKoneksi.pesan}</p>
                  </IonText>
                )}

                <IonButton expand="block" fill="clear" color="medium" onClick={kembaliKeAuth} disabled={memuat}>
                  Kembali ke Login / Daftar
                </IonButton>
              </div>
            </>
          )}
        </div>
      </IonContent>
    </IonPage>
  );
};

export default Auth;
