import { useCallback, useEffect, useMemo, useState } from 'react';
import { IonBadge, IonButton, IonCard, IonCardContent, IonChip, IonContent, IonHeader, IonInput, IonItem, IonLabel, IonList, IonModal, IonPage, IonSelect, IonSelectOption, IonSpinner, IonText, IonTitle, IonToolbar, useIonToast } from '@ionic/react';
import { api, daftarPesan } from '../api/client';
import type { BuatPesananRequest, MenuItem, MetodePembayaran, ResponsDaftarMenu, ResponsStruk } from '../types/api';
import { rupiah } from '../utils';

const Menu: React.FC = () => {
  const [menu, setMenu] = useState<MenuItem[]>([]);
  const [keranjang, setKeranjang] = useState<Record<number, number>>({});
  const [memuat, setMemuat] = useState(true);
  const [checkout, setCheckout] = useState(false);
  const [meja, setMeja] = useState<number>(1);
  const [metode, setMetode] = useState<MetodePembayaran>('tunai');
  const [mengirim, setMengirim] = useState(false);
  const [toast] = useIonToast();

  const muatMenu = useCallback(async () => {
    setMemuat(true);
    try { const hasil = await api.get<ResponsDaftarMenu>('/menu'); setMenu(hasil.data); }
    catch (error) { for (const pesan of daftarPesan(error)) await toast({ message: pesan, color: 'danger', duration: 3000 }); }
    finally { setMemuat(false); }
  }, [toast]);
  useEffect(() => { void muatMenu(); }, [muatMenu]);

  const jumlahItem = Object.values(keranjang).reduce((total, jumlah) => total + jumlah, 0);
  const totalPerkiraan = useMemo(() => menu.reduce((total, item) => total + (keranjang[item.id] ?? 0) * (typeof item.harga === 'number' ? item.harga : Number(String(item.harga).replace(/[^\d]/g, ''))), 0), [menu, keranjang]);
  const ubahJumlah = (id: number, delta: number) => setKeranjang((sebelumnya) => {
    const jumlah = Math.max(0, (sebelumnya[id] ?? 0) + delta);
    const baru = { ...sebelumnya };
    if (jumlah === 0) delete baru[id]; else baru[id] = jumlah;
    return baru;
  });

  const buatPesanan = async () => {
    const payload: BuatPesananRequest = { nomor_meja: meja, metode_pembayaran: metode, items: Object.entries(keranjang).map(([menu_id, jumlah]) => ({ menu_id: Number(menu_id), jumlah })) };
    if (!payload.items.length) return;
    setMengirim(true);
    try {
      const hasil = await api.post<ResponsStruk>('/pesanan', payload);
      setKeranjang({}); setCheckout(false);
      await toast({ message: `Pesanan #${hasil.data.id} berhasil dibuat.`, color: 'success', duration: 2500 });
      await muatMenu();
    } catch (error) {
      for (const pesan of daftarPesan(error)) await toast({ message: pesan, color: 'danger', duration: 3500 });
      await muatMenu();
    } finally { setMengirim(false); }
  };

  return <IonPage>
    <IonHeader><IonToolbar><IonTitle>Menu</IonTitle><IonButton slot="end" fill="clear" onClick={() => void muatMenu()}>Muat ulang</IonButton></IonToolbar></IonHeader>
    <IonContent className="ion-padding">
      <div className="welcome-panel"><p className="eyebrow">MENU KEDAI</p><h1>Temukan teman<br />untuk senjamu.</h1><p>Pilih menu favorit, lalu pesan langsung dari meja.</p></div>
      {memuat ? <div className="center-state"><IonSpinner /><p>Memuat menu...</p></div> : menu.length === 0 ? <div className="center-state"><p>Belum ada menu yang tersedia.</p></div> : <div className="menu-grid">
        {menu.map((item) => <IonCard className="menu-card" key={item.id}>
          <IonCardContent>
            <div className="menu-card-top"><IonChip color={item.bisa_dipesan ? 'success' : 'medium'}>{item.bisa_dipesan ? 'Tersedia' : 'Habis'}</IonChip><span className="menu-category">{item.kategori ?? 'Menu'}</span></div>
            <h2>{item.nama}</h2><p className="muted">{item.ukuran ?? 'Satu porsi'}</p>
            <div className="menu-card-bottom"><strong>{rupiah(item.harga)}</strong>
              {item.bisa_dipesan ? <div className="quantity-control"><IonButton size="small" fill="outline" onClick={() => ubahJumlah(item.id, -1)} disabled={!keranjang[item.id]}>−</IonButton><IonBadge color="light">{keranjang[item.id] ?? 0}</IonBadge><IonButton size="small" onClick={() => ubahJumlah(item.id, 1)}>+</IonButton></div> : <span className="muted small">Tidak tersedia</span>}
            </div>
          </IonCardContent>
        </IonCard>)}
      </div>}
      <div className="cart-bar"><div><span className="small muted">{jumlahItem} item dipilih</span><strong>{rupiah(totalPerkiraan)}</strong></div><IonButton disabled={jumlahItem === 0} onClick={() => setCheckout(true)}>Lanjut pesan</IonButton></div>
      <IonModal isOpen={checkout} onDidDismiss={() => setCheckout(false)}>
        <IonHeader><IonToolbar><IonTitle>Konfirmasi pesanan</IonTitle><IonButton slot="end" fill="clear" onClick={() => setCheckout(false)}>Tutup</IonButton></IonToolbar></IonHeader>
        <IonContent className="ion-padding">
          <h2>Ringkasan</h2>
          <IonList>{menu.filter((item) => keranjang[item.id]).map((item) => <IonItem key={item.id}><IonLabel><h3>{item.nama} × {keranjang[item.id]}</h3><p>{rupiah(item.harga)} / item</p></IonLabel></IonItem>)}</IonList>
          <div className="form-stack checkout-form">
            <IonSelect label="Nomor meja" labelPlacement="stacked" fill="outline" value={meja} onIonChange={(e) => setMeja(Number(e.detail.value))}>{Array.from({ length: 10 }, (_, i) => i + 1).map((nomor) => <IonSelectOption key={nomor} value={nomor}>Meja {nomor}</IonSelectOption>)}</IonSelect>
            <IonSelect label="Metode pembayaran" labelPlacement="stacked" fill="outline" value={metode} onIonChange={(e) => setMetode(e.detail.value as MetodePembayaran)}><IonSelectOption value="tunai">Tunai</IonSelectOption><IonSelectOption value="qris">QRIS</IonSelectOption></IonSelect>
            <IonText color="medium"><p>Total akhir dihitung dan dikonfirmasi oleh server setelah pesanan dibuat. Harga di atas hanya perkiraan subtotal.</p></IonText>
            <IonButton expand="block" onClick={() => void buatPesanan()} disabled={mengirim}>{mengirim ? 'Mengirim pesanan...' : 'Buat pesanan'}</IonButton>
          </div>
        </IonContent>
      </IonModal>
    </IonContent>
  </IonPage>;
};
export default Menu;
