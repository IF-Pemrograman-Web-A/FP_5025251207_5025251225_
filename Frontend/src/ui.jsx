import { useEffect } from 'react';

export const Spinner = () => (
  <div className="flex justify-center p-12" role="status" aria-label="Memuat">
    <div className="h-8 w-8 animate-spin rounded-full border-2 border-ink/10 border-t-brand" />
  </div>
);

export const Empty = ({ children }) => (
  <p className="rounded-xl border border-dashed border-ink/15 p-8 text-center text-sm text-ink-2">{children}</p>
);

export function Confirm({ open, title, text, confirmLabel = 'Hapus', onYes, onNo }) {
  useEffect(() => {
    if (!open) return;
    const h = (e) => e.key === 'Escape' && onNo();
    window.addEventListener('keydown', h);
    return () => window.removeEventListener('keydown', h);
  }, [open, onNo]);
  if (!open) return null;
  return (
    <div className="fixed inset-0 z-40 flex items-center justify-center bg-ink/40 p-4" role="dialog" aria-modal="true">
      <div className="w-full max-w-sm rounded-2xl bg-white p-6">
        <h2 className="text-lg">{title}</h2>
        <p className="mt-2 text-sm text-ink-2">{text}</p>
        <div className="mt-6 flex justify-end gap-2">
          <button className="btn-ghost" onClick={onNo}>Batal</button>
          <button className="btn-danger" onClick={onYes}>{confirmLabel}</button>
        </div>
      </div>
    </div>
  );
}

// Tanda khas: titik status stok
export const Stock = ({ n }) => {
  const [dot, label] = n < 1 ? ['bg-danger', 'Stok habis'] : n <= 5 ? ['bg-warn', `Sisa ${n}`] : ['bg-brand', `Stok ${n}`];
  return (
    <span className="inline-flex items-center gap-2 text-xs tabular-nums text-ink-3">
      <span className={`h-2 w-2 rounded-full ${dot}`} />
      {label}
    </span>
  );
};

const LABEL = { waiting_payment: 'Menunggu pembayaran', processing: 'Diproses', completed: 'Selesai', cancelled: 'Dibatalkan' };

// Status ringkas untuk daftar admin
export const StatusBadge = ({ order }) => {
  const s = order.order_status;
  const dot = s === 'completed' ? 'bg-brand' : s === 'cancelled' ? 'bg-danger' : 'bg-warn';
  return (
    <span className="inline-flex items-center gap-2 text-sm text-ink-2">
      <span className={`h-2 w-2 rounded-full ${dot}`} />
      {LABEL[s] || s}
    </span>
  );
};

const STEPS = [['waiting_payment', 'Menunggu bayar'], ['processing', 'Diproses'], ['completed', 'Selesai']];

// Lintasan status pesanan untuk pembeli
export const Track = ({ order }) => {
  if (order.order_status === 'cancelled') return <p className="text-sm text-danger">Dibatalkan</p>;
  const at = STEPS.findIndex(([k]) => k === order.order_status);
  return (
    <ol className="flex flex-wrap items-center gap-2 text-xs text-ink-3" aria-label="Status pesanan">
      {STEPS.map(([k, label], i) => (
        <li key={k} className="flex items-center gap-2">
          {i > 0 && <span className={`h-px w-4 sm:w-8 ${i <= at ? 'bg-brand' : 'bg-ink/15'}`} />}
          <span className={`h-2 w-2 rounded-full ${i <= at ? 'bg-brand' : 'bg-ink/15'}`} />
          <span className={i === at ? 'font-medium text-ink' : ''}>{label}</span>
        </li>
      ))}
    </ol>
  );
};

// Warna lembut per kategori, dipakai selama produk belum punya foto
const TONES = [['#e9e1d8', '#6b5a49'], ['#dfe6db', '#4b6554'], ['#eadfce', '#7a6240'], ['#e6e6e2', '#615f59']];

export const ProductImage = ({ url, name, tone = 0, className = '' }) => {
  if (url) return <img src={url} alt={name} loading="lazy" className={`object-cover ${className}`} />;
  const [bg, fg] = TONES[Math.abs(Number(tone) || 0) % TONES.length];
  return (
    <div className={`flex items-center justify-center text-4xl font-medium ${className}`} style={{ background: bg, color: fg }} aria-hidden="true">
      {name?.[0] || '?'}
    </div>
  );
};