import { useCallback, useEffect, useState } from 'react';
import { api, pick, rupiah } from '../api.js';
import { useApp } from '../store.jsx';
import { Confirm, Empty, ProductImage, Spinner, Stock, StatusBadge } from '../ui.jsx';

export default function Admin() {
  const [tab, setTab] = useState('products');
  const tabs = [['products', 'Produk'], ['categories', 'Kategori'], ['orders', 'Pesanan']];
  return (
    <>
      <h1 className="text-2xl tracking-tight">Kelola toko</h1>
      <div className="mt-4 flex gap-2 border-b border-ink/10" role="tablist">
        {tabs.map(([k, l]) => (
          <button
            key={k}
            role="tab"
            aria-selected={tab === k}
            className={`-mb-px border-b-2 px-3 py-2 text-sm transition-colors ${tab === k ? 'border-brand font-medium text-ink' : 'border-transparent text-ink-2 hover:text-ink'}`}
            onClick={() => setTab(k)}
          >
            {l}
          </button>
        ))}
      </div>
      <div className="mt-6">
        {tab === 'products' && <Products />}
        {tab === 'categories' && <Categories />}
        {tab === 'orders' && <AdminOrders />}
      </div>
    </>
  );
}

function useList(path, key) {
  const { toast } = useApp();
  const [rows, setRows] = useState(null);
  const load = useCallback(
    () => api.get(path).then((d) => setRows(pick(d, key))).catch((e) => { toast(e.message, 'err'); setRows([]); }),
    [path, key, toast]
  );
  useEffect(() => { load(); }, [load]);
  return [rows, load];
}

function Categories() {
  const { toast } = useApp();
  const [rows, load] = useList('/admin/categories', 'categories');
  const [edit, setEdit] = useState(null);
  const [del, setDel] = useState(null);

  async function save(e) {
    e.preventDefault();
    try {
      edit.id ? await api.patch(`/admin/categories/${edit.id}`, edit) : await api.post('/admin/categories', edit);
      toast('Kategori disimpan');
      setEdit(null);
      load();
    } catch (err) {
      toast(err.message, 'err');
    }
  }
  async function remove() {
    try { await api.del(`/admin/categories/${del.id}`); toast('Kategori dihapus'); load(); }
    catch (err) { toast(err.message, 'err'); }
    setDel(null);
  }

  if (!rows) return <Spinner />;
  return (
    <>
      <button className="btn-primary" onClick={() => setEdit({ name: '', description: '' })}>Tambah kategori</button>
      {edit && (
        <form onSubmit={save} className="mt-4 space-y-4 rounded-xl border border-ink/10 bg-white p-5">
          <div>
            <label className="label" htmlFor="cn">Nama</label>
            <input id="cn" className="field" required maxLength={80} value={edit.name} onChange={(e) => setEdit({ ...edit, name: e.target.value })} />
          </div>
          <div>
            <label className="label" htmlFor="cd">Deskripsi</label>
            <input id="cd" className="field" value={edit.description || ''} onChange={(e) => setEdit({ ...edit, description: e.target.value })} />
          </div>
          <div className="flex gap-2">
            <button className="btn-primary">Simpan</button>
            <button type="button" className="btn-ghost" onClick={() => setEdit(null)}>Batal</button>
          </div>
        </form>
      )}
      {rows.length === 0 ? (
        <div className="mt-4"><Empty>Belum ada kategori</Empty></div>
      ) : (
        <ul className="mt-4 divide-y divide-ink/10 rounded-xl border border-ink/10 bg-white">
          {rows.map((c) => (
            <li key={c.id} className="flex items-center gap-2 p-4">
              <div className="min-w-0 flex-1">
                <p className="font-medium">{c.name}</p>
                <p className="truncate text-sm text-ink-3">{c.description}</p>
              </div>
              <button className="btn-ghost" onClick={() => setEdit(c)}>Ubah</button>
              <button className="btn-ghost text-danger" onClick={() => setDel(c)}>Hapus</button>
            </li>
          ))}
        </ul>
      )}
      <Confirm open={!!del} title="Hapus kategori?" text={del?.name} onYes={remove} onNo={() => setDel(null)} />
    </>
  );
}

function Products() {
  const { toast } = useApp();
  const [rows, load] = useList('/admin/products', 'products');
  const [cats] = useList('/admin/categories', 'categories');
  const [edit, setEdit] = useState(null);
  const [file, setFile] = useState(null);
  const [preview, setPreview] = useState(null);
  const [del, setDel] = useState(null);
  const [busy, setBusy] = useState(false);

  function open(p) {
    setEdit(p || { name: '', description: '', price: '', stock: '', category_id: '' });
    setFile(null);
    setPreview(p?.image_url || null);
  }
  function pickFile(e) {
    const f = e.target.files[0];
    if (!f) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) return toast('Gambar harus JPG, PNG, atau WebP', 'err');
    if (f.size > 2 * 1024 * 1024) return toast('Ukuran gambar maksimal 2 MB', 'err');
    setFile(f);
    setPreview(URL.createObjectURL(f));
  }
  async function save(e) {
    e.preventDefault();
    const fd = new FormData();
    ['name', 'description', 'price', 'stock', 'category_id'].forEach((k) => fd.append(k, edit[k] ?? ''));
    if (file) fd.append('image', file);
    setBusy(true);
    try {
      // POST multipart juga dipakai untuk ubah, karena PHP tidak mengisi $_FILES pada PATCH
      await api.post(edit.id ? `/admin/products/${edit.id}` : '/admin/products', fd);
      toast('Produk disimpan');
      setEdit(null);
      load();
    } catch (err) {
      toast(err.message, 'err');
    }
    setBusy(false);
  }
  async function remove() {
    try { await api.del(`/admin/products/${del.id}`); toast('Produk dihapus'); load(); }
    catch (err) { toast(err.message, 'err'); }
    setDel(null);
  }

  const set = (k) => (e) => setEdit({ ...edit, [k]: e.target.value });
  if (!rows) return <Spinner />;
  return (
    <>
      <button className="btn-primary" onClick={() => open()}>Tambah produk</button>
      {edit && (
        <form onSubmit={save} className="mt-4 grid gap-4 rounded-xl border border-ink/10 bg-white p-5 sm:grid-cols-2">
          <div>
            <label className="label" htmlFor="pn">Nama</label>
            <input id="pn" className="field" required maxLength={150} value={edit.name} onChange={set('name')} />
          </div>
          <div>
            <label className="label" htmlFor="pc">Kategori</label>
            <select id="pc" className="field" required value={edit.category_id} onChange={set('category_id')}>
              <option value="">Pilih kategori</option>
              {(cats || []).map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </div>
          <div>
            <label className="label" htmlFor="pp">Harga (Rp)</label>
            <input id="pp" type="number" min="0" className="field" required value={edit.price} onChange={set('price')} />
          </div>
          <div>
            <label className="label" htmlFor="ps">Stok</label>
            <input id="ps" type="number" min="0" className="field" required value={edit.stock} onChange={set('stock')} />
          </div>
          <div className="sm:col-span-2">
            <label className="label" htmlFor="pd">Deskripsi</label>
            <textarea id="pd" rows="2" className="field h-auto py-2" value={edit.description || ''} onChange={set('description')} />
          </div>
          <div className="flex items-center gap-4 sm:col-span-2">
            <ProductImage url={preview} name={edit.name} tone={edit.category_id} className="h-16 w-16 shrink-0 rounded-lg" />
            <div>
              <label className="label" htmlFor="pi">Gambar (JPG, PNG, WebP, maksimal 2 MB)</label>
              <input id="pi" type="file" accept="image/jpeg,image/png,image/webp" className="text-sm" onChange={pickFile} />
            </div>
          </div>
          <div className="flex gap-2 sm:col-span-2">
            <button className="btn-primary" disabled={busy}>{busy ? 'Menyimpan' : 'Simpan'}</button>
            <button type="button" className="btn-ghost" onClick={() => setEdit(null)}>Batal</button>
          </div>
        </form>
      )}
      {rows.length === 0 ? (
        <div className="mt-4"><Empty>Belum ada produk</Empty></div>
      ) : (
        <ul className="mt-4 divide-y divide-ink/10 rounded-xl border border-ink/10 bg-white">
          {rows.map((p) => (
            <li key={p.id} className="flex flex-wrap items-center gap-4 p-4">
              <ProductImage url={p.image_url} name={p.name} tone={p.category_id} className="h-12 w-12 shrink-0 rounded-lg" />
              <div className="min-w-0 flex-1">
                <p className="font-medium">{p.name}</p>
                <p className="text-sm text-ink-3">{p.category_name}</p>
              </div>
              <div className="text-right">
                <p className="text-sm font-medium tabular-nums">{rupiah(p.price)}</p>
                <Stock n={Number(p.stock)} />
              </div>
              <div className="flex gap-2">
                <button className="btn-ghost" onClick={() => open(p)}>Ubah</button>
                <button className="btn-ghost text-danger" onClick={() => setDel(p)}>Hapus</button>
              </div>
            </li>
          ))}
        </ul>
      )}
      <Confirm open={!!del} title="Hapus produk?" text={del?.name} onYes={remove} onNo={() => setDel(null)} />
    </>
  );
}

function AdminOrders() {
  const { toast } = useApp();
  const [rows, load] = useList('/admin/orders', 'orders');

  async function setStatus(o, order_status) {
    try {
      await api.patch(`/admin/orders/${o.id}`, { order_status });
      toast('Status pesanan diperbarui');
      load();
    } catch (e) {
      toast(e.message, 'err');
    }
  }

  if (!rows) return <Spinner />;
  if (rows.length === 0) return <Empty>Belum ada pesanan</Empty>;
  return (
    <ul className="space-y-3">
      {rows.map((o) => (
        <li key={o.id} className="rounded-xl border border-ink/10 bg-white p-5">
          <div className="flex flex-wrap items-baseline justify-between gap-2">
            <div>
              <p className="font-medium tabular-nums">{o.order_code}</p>
              <p className="text-sm text-ink-3">{o.customer_name}</p>
            </div>
            <p className="font-medium tabular-nums">{rupiah(o.total_amount)}</p>
          </div>
          <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
            <StatusBadge order={o} />
            <div className="flex gap-2">
              {o.payment_status === 'paid' && o.order_status === 'processing' && (
                <button className="btn-primary" onClick={() => setStatus(o, 'completed')}>Tandai selesai</button>
              )}
              {o.payment_status === 'pending' && o.order_status === 'waiting_payment' && (
                <button className="btn-ghost text-danger" onClick={() => setStatus(o, 'cancelled')}>Batalkan</button>
              )}
            </div>
          </div>
        </li>
      ))}
    </ul>
  );
}