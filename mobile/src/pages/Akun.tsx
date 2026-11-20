import {
  IonButton,
  IonContent,
  IonHeader,
  IonItem,
  IonLabel,
  IonList,
  IonPage,
  IonTitle,
  IonToolbar,
  useIonAlert,
} from '@ionic/react';
import { useNavigate } from 'react-router-dom';

import { useAuth } from '../auth/AuthContext';

const Akun: React.FC = () => {
  const { pengguna, keluar } = useAuth();
  const navigate = useNavigate();
  const [alert] = useIonAlert();
  const konfirmasiKeluar = () =>
    alert({
      header: 'Keluar akun?',
      message: 'Kamu perlu login kembali untuk membuat pesanan.',
      buttons: [
        { text: 'Batal', role: 'cancel' },
        {
          text: 'Keluar',
          role: 'destructive',
          handler: () => {
            void keluar();
          },
        },
      ],
    });
  return (
    <IonPage>
      <IonHeader>
        <IonToolbar>
          <IonTitle>Akun</IonTitle>
        </IonToolbar>
      </IonHeader>
      <IonContent className="ion-padding">
        <div className="account-panel">
          <div className="account-avatar">{pengguna?.no_hp?.slice(-2) ?? 'KS'}</div>
          <p className="eyebrow">AKUN PELANGGAN</p>
          <h2>{pengguna?.no_hp ?? 'Pelanggan'}</h2>
          <p className="muted">ID pelanggan #{pengguna?.id}</p>
        </div>
        <IonList inset>
          <IonItem button onClick={() => navigate('/alamat-server')}>
            <IonLabel>
              <h2>Pengaturan server</h2>
              <p>Atur alamat koneksi aplikasi</p>
            </IonLabel>
          </IonItem>
        </IonList>
        <IonButton expand="block" color="danger" fill="outline" onClick={() => konfirmasiKeluar()}>
          Keluar akun
        </IonButton>
      </IonContent>
    </IonPage>
  );
};
export default Akun;
