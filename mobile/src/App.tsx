import {
  IonApp,
  IonIcon,
  IonLabel,
  IonLoading,
  IonRouterOutlet,
  IonTabBar,
  IonTabButton,
  IonTabs,
  setupIonicReact,
} from '@ionic/react';

import { IonReactRouter } from '@ionic/react-router';
import { Navigate, Route, useLocation } from 'react-router-dom';

import {
  cafeOutline,
  receiptOutline,
  personCircleOutline,
} from 'ionicons/icons';

import { AuthProvider, useAuth } from './auth/AuthContext';

import AlamatServer from './pages/AlamatServer';
import Auth from './pages/Auth';
import GantiPassword from './pages/GantiPassword';
import Menu from './pages/Menu';
import Pesanan from './pages/Pesanan';
import DetailPesanan from './pages/DetailPesanan';
import Akun from './pages/Akun';

import '@ionic/react/css/core.css';
import '@ionic/react/css/normalize.css';
import '@ionic/react/css/structure.css';
import '@ionic/react/css/typography.css';
import '@ionic/react/css/padding.css';
import '@ionic/react/css/float-elements.css';
import '@ionic/react/css/text-alignment.css';
import '@ionic/react/css/text-transformation.css';
import '@ionic/react/css/flex-utils.css';
import '@ionic/react/css/display.css';

import './theme/variables.css';
import './theme/app.css';

setupIonicReact();

const AreaPelanggan: React.FC = () => {
  const { pengguna, memuat } = useAuth();
  const lokasi = useLocation();

  if (memuat) {
    return <IonLoading isOpen message="Memeriksa sesi..." />;
  }

  if (!pengguna) {
    return <Navigate to="/auth" replace />;
  }

  if (
    pengguna.wajib_ubah_password &&
    lokasi.pathname !== '/ganti-password'
  ) {
    return <Navigate to="/ganti-password" replace />;
  }

  if (
    !pengguna.wajib_ubah_password &&
    lokasi.pathname === '/ganti-password'
  ) {
    return <Navigate to="/menu" replace />;
  }

  return (
    <IonTabs>
      <IonRouterOutlet>
        <Route path="/menu" element={<Menu />} />
        <Route path="/pesanan" element={<Pesanan />} />
        <Route path="/pesanan/:id" element={<DetailPesanan />} />
        <Route path="/akun" element={<Akun />} />
        <Route path="/ganti-password" element={<GantiPassword />} />
        <Route path="/" element={<Navigate to="/menu" replace />} />
      </IonRouterOutlet>

      {!pengguna.wajib_ubah_password && (
        <IonTabBar slot="bottom">
          <IonTabButton tab="menu" href="/menu">
            <IonIcon icon={cafeOutline} />
            <IonLabel>Menu</IonLabel>
          </IonTabButton>

          <IonTabButton tab="pesanan" href="/pesanan">
            <IonIcon icon={receiptOutline} />
            <IonLabel>Pesanan</IonLabel>
          </IonTabButton>

          <IonTabButton tab="akun" href="/akun">
            <IonIcon icon={personCircleOutline} />
            <IonLabel>Akun</IonLabel>
          </IonTabButton>
        </IonTabBar>
      )}
    </IonTabs>
  );
};

const AppRoutes: React.FC = () => {
  const { pengguna, memuat } = useAuth();

  if (memuat) {
    return <IonLoading isOpen message="Menyiapkan aplikasi..." />;
  }

  return (
    <IonRouterOutlet>
      <Route path="/alamat-server" element={<AlamatServer />} />

      <Route
        path="/auth"
        element={
          pengguna ? (
            <Navigate
              to={
                pengguna.wajib_ubah_password
                  ? '/ganti-password'
                  : '/menu'
              }
              replace
            />
          ) : (
            <Auth />
          )
        }
      />

      <Route path="/*" element={<AreaPelanggan />} />
    </IonRouterOutlet>
  );
};

const App: React.FC = () => (
  <IonApp>
    <AuthProvider>
      <IonReactRouter>
        <AppRoutes />
      </IonReactRouter>
    </AuthProvider>
  </IonApp>
);

export default App;