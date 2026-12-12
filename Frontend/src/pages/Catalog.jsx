import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { api, pick, rupiah } from '../api.js';
import { useApp } from '../store.jsx';
import { Empty, ProductImage, Spinner, Stock } from '../ui.jsx';

import americanoImg from '../gambar/Americano.jpg';
import browniesImg from '../gambar/Brownies.jpg';
import cookieImg from '../gambar/Cookie.jpg';
import croissantImg from '../gambar/Croissant.jpg';
import hotBlackImg from '../gambar/HotBlack.jpg';
import kopsuCaramelImg from '../gambar/KopsuCaramel.jpg';
import kopsuGulaArenImg from '../gambar/KopsuGulaAren.jpg';
import matchaImg from '../gambar/Matcha.jpg';
import pourOverImg from '../gambar/PourOver.jpg';

const GAMBAR_MENU = {
  'Fudgy Espresso Brownies': browniesImg,
  'Chocolate Chip Cookie': cookieImg,
  'Butter Croissant': croissantImg,
  'Kopsu Caramel Cream': kopsuCaramelImg,
  'Kopsu Gula Aren DuaArah': kopsuGulaArenImg,
  'Dirty Matcha Espresso': matchaImg,
  'Iced Americano': americanoImg,
  'Hot Long Black': hotBlackImg,
  'DuaArah Signature Pour Over': pourOverImg,
};

export default function Catalog() {
  const { user, toast, refreshCart } = useApp();
  const nav = useNavigate();
  const [cats, setCats] = useState([]);
  const [products, setProducts] = useState(null);
  const [f, setF] = useState({ q: '', category_id: '', min_price: '', max_price: '' });
  const [busy, setBusy] = useState(null);

  useEffect(() => {
    api.get('/categories').then((d) => setCats(pick(d, 'categories'))).catch(() => {});
  }, []);

  useEffect(() => {
    setProducts(null);
    const t = setTimeout(() => {
      const qs = new URLSearchParams(Object.entries(f).filter(([, v]) => v !== '')).toString();
      api.get('/products' + (qs ? '?' + qs : ''))
        .then((d) => setProducts(pick(d, 'products')))
        .catch((e) => { toast(e.message, 'err'); setProducts([]); });
    }, 250); // tunggu 250 ms setelah berhenti mengetik
    return () => clearTimeout(t);
  }, [f, toast]);

  async function add(p) {
    if (!user) return nav('/masuk');
    setBusy(p.id);
    try {
      await api.post('/cart/items', { product_id: p.id, quantity: 1 });
      await refreshCart();
      toast(`${p.name} masuk keranjang`);
    } catch (e) {
      toast(e.message, 'err');
    }
    setBusy(null);
  }

  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });

  return (
    <>
      <div className="flex items-baseline justify-between">
        <h1 className="text-2xl tracking-tight">Menu</h1>
        {products && <p className="text-sm tabular-nums text-ink-3">{products.length} item</p>}
      </div>

      <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <input className="field" type="search" placeholder="Cari menu" aria-label="Cari menu" value={f.q} onChange={set('q')} />
        <select className="field" aria-label="Kategori" value={f.category_id} onChange={set('category_id')}>
          <option value="">Semua kategori</option>
          {cats.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>
        <input className="field" type="number" min="0" placeholder="Harga minimum" aria-label="Harga minimum" value={f.min_price} onChange={set('min_price')} />
        <input className="field" type="number" min="0" placeholder="Harga maksimum" aria-label="Harga maksimum" value={f.max_price} onChange={set('max_price')} />
      </div>

      {products === null ? <Spinner /> : products.length === 0 ? (
        <div className="mt-6"><Empty>Tidak ada menu yang cocok. Ubah kata kunci atau filter</Empty></div>
      ) : (
     <ul className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {products.map((p) => {
            const foto = p.image_url || GAMBAR_MENU[p.name];
            return (
              <li key={p.id} className="overflow-hidden rounded-xl border border-ink/10 bg-white">
                <ProductImage url={foto} name={p.name} tone={p.category_id} className="h-44 w-full" />
                <div className="p-4">
                  <p className="text-xs text-ink-3">{p.category_name}</p>
                  <h2 className="mt-1 text-base">{p.name}</h2>
                  <p className="mt-1 line-clamp-2 text-sm text-ink-2">{p.description}</p>
                  <div className="mt-4 flex items-end justify-between">
                    <div>
                      <p className="font-medium tabular-nums">{rupiah(p.price)}</p>
                      <Stock n={Number(p.stock)} />
                    </div>
                    {user?.role !== 'admin' && (
                      <button className="btn-primary" disabled={p.stock < 1 || busy === p.id} onClick={() => add(p)}>
                        {busy === p.id ? 'Menambah' : 'Tambah'}
                      </button>
                    )}
                  </div>
                </div>
              </li>
            );
          })}
        </ul>
      )}
    </>
  );
}