import {
  IonBackButton,
  IonButtons,
  IonCard,
  IonCardContent,
  IonChip,
  IonContent,
  IonHeader,
  IonPage,
  IonSpinner,
  IonTitle,
  IonToolbar,
  useIonToast,
} from '@ionic/react';
import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';

import { api, daftarPesan } from '../api/client';
import type { ResponsStruk, StrukPesanan } from '../types/api';
import { labelStatus, rupiah, tanggal } from '../utils';

const DetailPesanan: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const [data, setData] = useState<StrukPesanan | null>(null);
  const [memuat, setMemuat] = useState(true);
  const [toast] = useIonToast();
  useEffect(() => {
    let aktif = true;
    void api
      .get<ResponsStruk>(`/pesanan/${id}`)
      .then((hasil) => {
        if (aktif) setData(hasil.data);
      })
      .catch(async (error) => {
        for (const pesan of daftarPesan(error)) await toast({ message: pesan, color: 'danger', duration: 3000 });
      })
      .finally(() => {
        if (aktif) setMemuat(false);
      });
    return () => {
      aktif = false;
    };
  }, [id, toast]);
  return (
    <IonPage>
      <IonHeader>
        <IonToolbar>
          <IonButtons slot="start">
            <IonBackButton defaultHref="/pesanan" />
          </IonButtons>
          <IonTitle>Detail Pesanan</IonTitle>
        </IonToolbar>
      </IonHeader>
      <IonContent className="ion-padding">
        {memuat ? (
          <div className="center-state">
            <IonSpinner />
          </div>
        ) : !data ? (
          <div className="center-state">
            <p>Pesanan tidak ditemukan.</p>
          </div>
        ) : (
          <>
            <div className="receipt-heading">
              <p className="eyebrow">STRUK PEMESANAN</p>
              <h1>ORD-{String(data.id).padStart(5, '0')}</h1>

              <IonChip color={data.status === 'selesai' ? 'success' : data.status === 'batal' ? 'medium' : 'warning'}>
                {labelStatus(data.status)}
              </IonChip>

              <p className="muted">{tanggal(data.dibuat_pada)}</p>
            </div>

            <IonCard className="receipt-card">
              <IonCardContent>
                <div className="receipt-meta">
                  <span>Nomor meja</span>
                  <strong>{data.nomor_meja}</strong>
                </div>
                <div className="receipt-meta">
                  <span>Pembayaran</span>
                  <strong>{data.metode_pembayaran.toUpperCase()}</strong>
                </div>
                <div className="receipt-divider" />
                {data.item.map((item, index) => (
                  <div className="receipt-item" key={`${item.menu}-${index}`}>
                    <div>
                      <strong>{item.menu ?? 'Menu'}</strong>
                      <p className="muted">
                        {item.ukuran ?? ''} · {item.jumlah} × {rupiah(item.harga)}
                      </p>
                    </div>
                    <strong>{rupiah(item.subtotal)}</strong>
                  </div>
                ))}
                <div className="receipt-divider" />
                <div className="receipt-meta">
                  <span>Subtotal</span>
                  <span>{rupiah(data.subtotal)}</span>
                </div>
                <div className="receipt-meta">
                  <span>Service charge</span>
                  <span>{rupiah(data.service_charge)}</span>
                </div>
                <div className="receipt-meta">
                  <span>Pajak</span>
                  <span>{rupiah(data.pajak)}</span>
                </div>
                <div className="receipt-total">
                  <span>Total</span>
                  <strong>{rupiah(data.total)}</strong>
                </div>
              </IonCardContent>
            </IonCard>
          </>
        )}
      </IonContent>
    </IonPage>
  );
};
export default DetailPesanan;
