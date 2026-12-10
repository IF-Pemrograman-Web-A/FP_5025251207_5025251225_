import { useCallback, useEffect, useState } from 'react';
import { api, pick, rupiah } from '../api.js';
import { useApp } from '../store.jsx';
import { Empty, Spinner, Track } from '../ui.jsx';

export default function Orders() {
  const { toast } = useApp();
  const [orders, setOrders] = useState(null);
  const [busy, setBusy] = useState(null);

  const load = useCallback(
    () => api.get('/orders').then((d) => setOrders(pick(d, 'orders'))).catch((e) => toast(e.message, 'err')),
    [toast]
  );
  useEffect(() => { load(); }, [load]);

  async function pay(o) {
    setBusy(o.id);
    try {
      await api.post(`/orders/${o.id}/pay`);
      toast('Pembayaran berhasil');
      await load();
    } catch (e) {
      toast(e.message, 'err');
    }
    setBusy(null);
  }

  if (!orders) return <Spinner />;
  return (
    <>
      <h1 className="text-2xl tracking-tight">Pesanan saya</h1>
      {orders.length === 0 ? (
        <div className="mt-6"><Empty>Belum ada pesanan</Empty></div>
      ) : (
        <ul className="mt-6 space-y-4">
          {orders.map((o) => (
            <li key={o.id} className="rounded-xl border border-ink/10 bg-white p-5">
              <div className="flex flex-wrap items-baseline justify-between gap-2">
                <p className="font-medium tabular-nums">{o.order_code}</p>
                <p className="font-medium tabular-nums">{rupiah(o.total_amount)}</p>
              </div>
              <div className="mt-3"><Track order={o} /></div>
              <ul className="mt-4 space-y-1 border-t border-ink/10 pt-4 text-sm text-ink-2">
                {(o.items || []).map((i) => (
                  <li key={i.id} className="flex justify-between">
                    <span>{i.quantity} × {i.name || i.product_name}</span>
                    <span className="tabular-nums">{rupiah(i.subtotal)}</span>
                  </li>
                ))}
              </ul>
              {o.payment_status === 'pending' && o.order_status === 'waiting_payment' && (
                <button className="btn-primary mt-4" disabled={busy === o.id} onClick={() => pay(o)}>
                  {busy === o.id ? 'Membayar' : `Bayar dengan ${o.payment_method === 'qris' ? 'QRIS' : 'tunai'}`}
                </button>
              )}
            </li>
          ))}
        </ul>
      )}
    </>
  );
}