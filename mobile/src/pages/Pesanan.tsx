import { IonButton, IonCard, IonCardContent, IonChip, IonContent, IonHeader, IonItem, IonLabel, IonList, IonPage, IonRefresher, IonRefresherContent, IonSpinner, IonTitle, IonToolbar, useIonToast } from '@ionic/react';
import { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';

import { api, daftarPesan } from '../api/client';
import type { Paginasi, RingkasanPesanan } from '../types/api';
import { labelStatus, rupiah, tanggal } from '../utils';

const warnaStatus = (status: RingkasanPesanan['status']) => status === 'selesai' ? 'success' : status === 'batal' ? 'medium' : status === 'diproses' ? 'tertiary' : 'warning';
const Pesanan: React.FC = () => {
  const [pesanan, setPesanan] = useState<RingkasanPesanan[]>([]);
  const [memuat, setMemuat] = useState(true);
  const [toast] = useIonToast();
  const navigate = useNavigate();
  const muat = useCallback(async () => {
    setMemuat(true);
    try {
      const hasil = await api.get<Paginasi<RingkasanPesanan> | { data: RingkasanPesanan[] }>('/pesanan');
      setPesanan(hasil.data);
    } catch (error) { for (const pesan of daftarPesan(error)) await toast({ message: pesan, color: 'danger', duration: 3000 }); }
    finally { setMemuat(false); }
  }, [toast]);
  useEffect(() => { void muat(); }, [muat]);
  return <IonPage><IonHeader><IonToolbar><IonTitle>Pesanan Saya</IonTitle><IonButton slot="end" fill="clear" onClick={() => void muat()}>Muat ulang</IonButton></IonToolbar></IonHeader>
    <IonContent className="ion-padding">
      <IonRefresher slot="fixed" onIonRefresh={(e) => { void muat().finally(() => e.detail.complete()); }}><IonRefresherContent /></IonRefresher>
      {memuat ? <div className="center-state"><IonSpinner /><p>Memuat pesanan...</p></div> : pesanan.length === 0 ? <div className="center-state"><h2>Belum ada pesanan</h2><p>Pesanan yang kamu buat akan muncul di sini.</p></div> : <IonList lines="none">{pesanan.map((item) => <IonCard className="order-card" key={item.id} button onClick={() => navigate(`/pesanan/${item.id}`)}><IonCardContent><div className="order-line"><div><p className="eyebrow">PESANAN #{item.id}</p><h2>Meja {item.nomor_meja}</h2></div><IonChip color={warnaStatus(item.status)}>{labelStatus(item.status)}</IonChip></div><p className="muted">{tanggal(item.dibuat_pada)} · {item.metode_pembayaran.toUpperCase()}</p><strong>{rupiah(item.total)}</strong></IonCardContent></IonCard>)}</IonList>}
    </IonContent></IonPage>;
};
export default Pesanan;
