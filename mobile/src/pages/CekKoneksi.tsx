import { Capacitor } from '@capacitor/core';
import {
    IonButton,
    IonContent,
    IonHeader,
    IonInput,
    IonPage,
    IonText,
    IonTitle,
    IonToolbar,
} from '@ionic/react';
import { useState } from 'react';

type Hasil =
  | { jenis: 'belum' }
  | { jenis: 'memuat' }
  | { jenis: 'respons'; status: number; isi: string; ms: number }
  | { jenis: 'gagal'; pesan: string };

const ALAMAT_BAWAAN: string = import.meta.env.VITE_API_BASE_URL ?? '';
const BATAS_WAKTU_MS = 8000;

const tunggu = (ms: number) =>
  new Promise<never>((_, tolak) =>
    setTimeout(() => tolak(new Error(`Waktu habis setelah ${ms / 1000} detik`)), ms),
  );

const CekKoneksi: React.FC = () => {
  const [alamat, setAlamat] = useState<string>(ALAMAT_BAWAAN);
  const [hasil, setHasil] = useState<Hasil>({ jenis: 'belum' });

  // Mengirim permintaan ke /api/me tanpa token untuk menguji koneksi ke server
  const tesKoneksi = async () => {
    const url = `${alamat.trim().replace(/\/+$/, '')}/api/me`;
    const mulai = Date.now();
    setHasil({ jenis: 'memuat' });

    try {
      const respons = await Promise.race([
        fetch(url, { headers: { Accept: 'application/json' } }),
        tunggu(BATAS_WAKTU_MS),
      ]);
      const isi = await respons.text();
      setHasil({ jenis: 'respons', status: respons.status, isi, ms: Date.now() - mulai });
    } catch (e) {
      setHasil({ jenis: 'gagal', pesan: e instanceof Error ? e.message : String(e) });
    }
  };

  return (
    <IonPage>
      <IonHeader>
        <IonToolbar>
          <IonTitle>Cek Koneksi Server</IonTitle>
        </IonToolbar>
      </IonHeader>

      <IonContent className="ion-padding">
        <p>Platform: {Capacitor.getPlatform()}</p>

        <IonInput
          label="Alamat server"
          labelPlacement="stacked"
          fill="outline"
          type="url"
          placeholder="http://localhost:8000"
          value={alamat}
          onIonInput={(e) => setAlamat(String(e.detail.value ?? ''))}
        />

        <IonButton
          expand="block"
          className="ion-margin-top"
          disabled={alamat.trim() === '' || hasil.jenis === 'memuat'}
          onClick={tesKoneksi}
        >
          {hasil.jenis === 'memuat' ? 'Menguji...' : 'Tes koneksi'}
        </IonButton>

        {hasil.jenis === 'respons' && (
          <div className="ion-margin-top">
            <IonText color={hasil.status === 401 ? 'success' : 'warning'}>
              <p>
                Status {hasil.status} ({hasil.ms} ms)
                {hasil.status === 401 && ' - server terjangkau'}
              </p>
            </IonText>
            <pre style={{ whiteSpace: 'pre-wrap' }}>{hasil.isi}</pre>
          </div>
        )}

        {hasil.jenis === 'gagal' && (
          <IonText color="danger">
            <p className="ion-margin-top">Gagal terhubung: {hasil.pesan}</p>
          </IonText>
        )}
      </IonContent>
    </IonPage>
  );
};

export default CekKoneksi;