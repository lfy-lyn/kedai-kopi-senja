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
import { useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { daftarPesan } from '../api/client';
import { useAuth } from '../auth/AuthContext';

const Auth: React.FC = () => {
  const { masuk, daftar } = useAuth();
  const navigate = useNavigate();
  const [mode, setMode] = useState<'masuk' | 'daftar'>('masuk');
  const [noHp, setNoHp] = useState('');
  const [password, setPassword] = useState('');
  const [konfirmasi, setKonfirmasi] = useState('');
  const [memuat, setMemuat] = useState(false);
  const [toast] = useIonToast();

  const kirim = async () => {
    if (!/^\d{10,15}$/.test(noHp)) {
      await toast({ message: 'Nomor HP harus terdiri dari 10–15 angka.', color: 'warning', duration: 2500 });
      return;
    }
    if (password.length < 8) {
      await toast({ message: 'Password minimal 8 karakter.', color: 'warning', duration: 2500 });
      return;
    }
    if (mode === 'daftar' && password !== konfirmasi) {
      await toast({ message: 'Konfirmasi password tidak sama.', color: 'warning', duration: 2500 });
      return;
    }
    setMemuat(true);
    try {
      if (mode === 'masuk') await masuk(noHp, password);
      else await daftar(noHp, password);
    } catch (error) {
      for (const pesan of daftarPesan(error)) await toast({ message: pesan, color: 'danger', duration: 3000 });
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
          <h1>{mode === 'masuk' ? 'Selamat datang.' : 'Buat akun pelanggan.'}</h1>
          <p className="muted">
            {mode === 'masuk' ? 'Masuk untuk mulai memesan favoritmu.' : 'Daftar menggunakan nomor HP aktif.'}
          </p>
          <IonSegment value={mode} onIonChange={(e) => setMode(e.detail.value as 'masuk' | 'daftar')}>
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
          <IonButton expand="block" fill="clear" color="medium" onClick={() => navigate('/alamat-server')}>
            Pengaturan alamat server
          </IonButton>
          <IonText color="medium">
            <p className="auth-foot">
              Dengan melanjutkan, kamu menyetujui penggunaan akun untuk pemesanan di Kedai Kopi Senja.
            </p>
          </IonText>
        </div>
      </IonContent>
    </IonPage>
  );
};
export default Auth;
