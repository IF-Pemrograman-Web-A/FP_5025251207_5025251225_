import { useCallback, useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { api, rupiah } from '../api.js';
import { useApp } from '../store.jsx';
import { Confirm, Empty, ProductImage, Spinner } from '../ui.jsx';

export default function Cart() {
  const { toast, refreshCart } = useApp();
  const nav = useNavigate();
  const [cart, setCart] = useState(null);
  const [method, setMethod] = useState('qris');
  const [notes, setNotes] = useState('');
  const [rm, setRm] = useState(null);
  const [busy, setBusy] = useState(false);

  const load = useCallback(() => api.get('/cart').then(setCart).catch((e) => toast(e.message, 'err')), [toast]);
  useEffect(() => { load(); }, [load]);

  async function qty(item, q) {
    if (q < 1) return;
    try { setCart(await api.patch(`/cart/items/${item.id}`, { quantity: q })); refreshCart(); }
    catch (e) { toast(e.message, 'err'); }
  }
  async function remove() {
    try { setCart(await api.del(`/cart/items/${rm.id}`)); refreshCart(); toast('Item dihapus'); }
    catch (e) { toast(e.message, 'err'); }
    setRm(null);
  }
  async function checkout() {
    setBusy(true);
    try {
      await api.post('/orders/checkout', { payment_method: method, notes });
      await refreshCart();
      toast('Pesanan dibuat, silakan bayar');
      nav('/pesanan');
    } catch (e) {
      toast(e.message, 'err');
    }
    setBusy(false);
  }

  if (!cart) return <Spinner />;
  const items = cart.items || [];
  return (
    <>
      <h1 className="text-2xl tracking-tight">Keranjang</h1>
      {items.length === 0 ? (
        <div className="mt-6"><Empty>Keranjang kosong. Pilih menu dulu</Empty></div>
      ) : (
        <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
          <ul className="space-y-3">
            {items.map((i) => (
              <li key={i.id} className="flex gap-4 rounded-xl border border-ink/10 bg-white p-4">
                <ProductImage url={i.image_url} name={i.name} tone={i.category_id} className="h-20 w-20 shrink-0 rounded-lg" />
                <div className="min-w-0 flex-1">
                  <p className="font-medium">{i.name}</p>
                  <p className="text-sm tabular-nums text-ink-3">{rupiah(i.price)}</p>
                  <div className="mt-3 flex items-center gap-2">
                    <button className="btn-ghost h-8 w-8 px-0" aria-label="Kurangi" onClick={() => qty(i, i.quantity - 1)}>−</button>
                    <span className="w-8 text-center text-sm tabular-nums">{i.quantity}</span>
                    <button className="btn-ghost h-8 w-8 px-0" aria-label="Tambah" onClick={() => qty(i, Number(i.quantity) + 1)}>+</button>
                    <button className="ml-auto text-sm text-ink-2 underline hover:text-danger" onClick={() => setRm(i)}>Hapus</button>
                  </div>
                </div>
                <p className="font-medium tabular-nums">{rupiah(i.subtotal)}</p>
              </li>
            ))}
          </ul>
          <aside className="h-fit space-y-4 rounded-xl border border-ink/10 bg-white p-5">
            <p className="flex items-baseline justify-between">
              <span className="text-ink-2">Total</span>
              <span className="text-xl font-medium tabular-nums">{rupiah(cart.total)}</span>
            </p>
            <div>
              <label className="label" htmlFor="m">Metode bayar</label>
              <select id="m" className="field" value={method} onChange={(e) => setMethod(e.target.value)}>
                <option value="qris">QRIS</option>
                <option value="cash">Tunai</option>
              </select>
            </div>
            <div>
              <label className="label" htmlFor="c">Catatan</label>
              <input id="c" className="field" maxLength={255} value={notes} onChange={(e) => setNotes(e.target.value)} />
            </div>
            <button className="btn-primary w-full" disabled={busy} onClick={checkout}>
              {busy ? 'Memproses' : 'Buat pesanan'}
            </button>
          </aside>
        </div>
      )}
      <Confirm open={!!rm} title="Hapus dari keranjang?" text={rm?.name} onYes={remove} onNo={() => setRm(null)} />
    </>
  );
}