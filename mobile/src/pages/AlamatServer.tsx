import {
    IonButton,
    IonContent,
    IonHeader,
    IonInput,
    IonPage,
    IonText,
    IonTitle,
    IonToolbar,
    useIonToast,
} from '@ionic/react';
import { useEffect, useState } from 'react';

import { ApiError, request } from '../api/client';
import {
    ALAMAT_BAWAAN,
    alamatSah,
    ambilAlamat,
    hapusAlamat,
    rapikanAlamat,
    simpanAlamat,
} from '../storage/session';

type Hasil =
  | { jenis: 'belum' }
  | { jenis: 'memuat' }
  | { jenis: 'terjangkau'; ms: number }
  | { jenis: 'gagal'; pesan: string };

const AlamatServer: React.FC = () => {
  const [alamat, setAlamat] = useState('');
  const [galatInput, setGalatInput] = useState<string | null>(null);
  const [hasil, setHasil] = useState<Hasil>({ jenis: 'belum' });
  const [tampilToast] = useIonToast();

  useEffect(() => {
    void ambilAlamat().then(setAlamat);
  }, []);

  // Mengirim permintaan tanpa token ke /api/me; jawaban 401 berarti server terjangkau
  const ujiKoneksi = async () => {
    const mulai = Date.now();
    setHasil({ jenis: 'memuat' });

    try {
      await request('GET', '/me', { butuhToken: false });
      setHasil({ jenis: 'terjangkau', ms: Date.now() - mulai });
    } catch (e) {
      if (e instanceof ApiError && e.jenis === 'http') {
        setHasil(
          e.status === 401
            ? { jenis: 'terjangkau', ms: Date.now() - mulai }
            : { jenis: 'gagal', pesan: `Server menjawab dengan status ${e.status}.` },
        );
      } else {
        setHasil({
          jenis: 'gagal',
          pesan: e instanceof Error ? e.message : 'Gagal terhubung.',
        });
      }
    }
  };

  const simpanDanUji = async () => {
    const bersih = rapikanAlamat(alamat);

    if (!alamatSah(bersih)) {
      setGalatInput('Alamat harus diawali http:// atau https://, contoh http://192.168.1.10:8000');
      return;
    }

    setGalatInput(null);
    setAlamat(bersih);
    await simpanAlamat(bersih);
    await tampilToast({ message: 'Alamat server disimpan', duration: 1500 });
    await ujiKoneksi();
  };

  const pakaiBawaan = async () => {
    await hapusAlamat();
    setAlamat(ALAMAT_BAWAAN);
    setGalatInput(null);
    setHasil({ jenis: 'belum' });
  };

  return (
    <IonPage>
      <IonHeader>
        <IonToolbar>
          <IonTitle>Alamat Server</IonTitle>
        </IonToolbar>
      </IonHeader>

      <IonContent className="ion-padding">
        <IonInput
          label="Alamat server"
          labelPlacement="stacked"
          fill="outline"
          type="url"
          autocapitalize="off"
          placeholder="http://192.168.1.10:8000"
          value={alamat}
          onIonInput={(e) => setAlamat(String(e.detail.value ?? ''))}
        />

        {galatInput && (
          <IonText color="danger">
            <p>{galatInput}</p>
          </IonText>
        )}

        <IonText color="medium">
          <p>
            Alamat bawaan: {ALAMAT_BAWAAN === '' ? '(kosong)' : ALAMAT_BAWAAN}. Di emulator Android,
            alamat komputer adalah http://10.0.2.2:8000.
          </p>
        </IonText>

        <IonButton
          expand="block"
          disabled={alamat.trim() === '' || hasil.jenis === 'memuat'}
          onClick={() => void simpanDanUji()}
        >
          {hasil.jenis === 'memuat' ? 'Menguji...' : 'Simpan dan tes koneksi'}
        </IonButton>

        <IonButton expand="block" fill="outline" onClick={() => void pakaiBawaan()}>
          Pakai alamat bawaan
        </IonButton>

        {hasil.jenis === 'terjangkau' && (
          <IonText color="success">
            <p>Server terjangkau ({hasil.ms} ms).</p>
          </IonText>
        )}

        {hasil.jenis === 'gagal' && (
          <IonText color="danger">
            <p>{hasil.pesan}</p>
          </IonText>
        )}
      </IonContent>
    </IonPage>
  );
};

export default AlamatServer;