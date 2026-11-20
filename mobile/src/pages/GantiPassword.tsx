import { IonButton, IonContent, IonInput, IonPage, IonText, useIonToast } from '@ionic/react';
import { useState } from 'react';

import { daftarPesan } from '../api/client';
import { useAuth } from '../auth/AuthContext';

const GantiPassword: React.FC = () => {
  const { gantiPassword, keluar } = useAuth();
  const [lama, setLama] = useState('');
  const [baru, setBaru] = useState('');
  const [ulang, setUlang] = useState('');
  const [memuat, setMemuat] = useState(false);
  const [toast] = useIonToast();
  const simpan = async () => {
    if (baru.length < 8) {
      await toast({
        message: 'Password baru minimal 8 karakter.',
        color: 'warning',
        position: 'top',
        duration: 3000,
        buttons: [{ text: '×', role: 'cancel' }],
      });
      return;
    }
    if (baru !== ulang) {
      await toast({
        message: 'Konfirmasi password tidak sama.',
        color: 'warning',
        position: 'top',
        duration: 3000,
        buttons: [{ text: '×', role: 'cancel' }],
      });
      return;
    }
    setMemuat(true);
    try {
      await gantiPassword(lama, baru);

      await toast({
        message: 'Password berhasil diperbarui.',
        color: 'success',
        position: 'top',
        duration: 3000,
        buttons: [{ text: '×', role: 'cancel' }],
      });
    } catch (error) {
      for (const pesan of daftarPesan(error)) {
        await toast({
          message: pesan,
          color: 'danger',
          position: 'top',
          duration: 3000,
          buttons: [{ text: '×', role: 'cancel' }],
        });
      }
    } finally {
      setMemuat(false);
    }
  };
  return (
    <IonPage>
      <IonContent className="ion-padding">
        <div className="page-narrow">
          <p className="eyebrow">KEAMANAN AKUN</p>
          <h1>Ganti password</h1>
          <IonText color="medium">
            <p>Password sementara harus diganti sebelum kamu bisa memesan.</p>
          </IonText>
          <div className="form-stack">
            <IonInput
              label="Password saat ini"
              labelPlacement="stacked"
              fill="outline"
              type="password"
              value={lama}
              onIonInput={(e) => setLama(String(e.detail.value ?? ''))}
            />
            <IonInput
              label="Password baru"
              labelPlacement="stacked"
              fill="outline"
              type="password"
              value={baru}
              onIonInput={(e) => setBaru(String(e.detail.value ?? ''))}
            />
            <IonInput
              label="Ulangi password baru"
              labelPlacement="stacked"
              fill="outline"
              type="password"
              value={ulang}
              onIonInput={(e) => setUlang(String(e.detail.value ?? ''))}
            />
            <IonButton expand="block" onClick={() => void simpan()} disabled={memuat}>
              {memuat ? 'Menyimpan...' : 'Simpan password'}
            </IonButton>
            <IonButton expand="block" fill="clear" color="medium" onClick={() => void keluar()}>
              Keluar akun
            </IonButton>
          </div>
        </div>
      </IonContent>
    </IonPage>
  );
};
export default GantiPassword;
