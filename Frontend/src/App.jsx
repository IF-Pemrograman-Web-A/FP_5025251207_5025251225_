import { Link, NavLink, Navigate, Route, Routes, useNavigate } from 'react-router-dom';
import { api } from './api.js';
import { useApp } from './store.jsx';
import { Spinner } from './ui.jsx';
import Catalog from './pages/Catalog.jsx';
import Auth from './pages/Auth.jsx';
import Cart from './pages/Cart.jsx';
import Orders from './pages/Orders.jsx';
import Admin from './pages/Admin.jsx';

function Guard({ role, children }) {
  const { user } = useApp();
  if (user === undefined) return <Spinner />;
  if (!user) return <Navigate to="/masuk" replace />;
  if (role && user.role !== role) return <Navigate to="/" replace />;
  return children;
}

export default function App() {
  const { user, setUser, cartCount, toast } = useApp();
  const nav = useNavigate();
  const link = ({ isActive }) =>
    `rounded-lg px-3 py-2 text-sm transition-colors ${isActive ? 'bg-sunk font-medium text-ink' : 'text-ink-2 hover:bg-sunk'}`;

  async function logout() {
    await api.post('/auth/logout');
    setUser(null);
    toast('Anda sudah keluar');
    nav('/');
  }

  return (
    <>
      <header className="sticky top-0 z-30 border-b border-ink/10 bg-paper">
        <nav className="mx-auto flex max-w-6xl flex-wrap items-center gap-1 px-4 py-3">
          <Link to="/" className="mr-4 text-lg font-semibold text-brand">DuaArah</Link>
          <NavLink to="/" end className={link}>Menu</NavLink>
          {user?.role === 'customer' && <NavLink to="/pesanan" className={link}>Pesanan</NavLink>}
          {user?.role === 'admin' && <NavLink to="/admin" className={link}>Kelola</NavLink>}
          <div className="ml-auto flex items-center gap-1">
            {user?.role !== 'admin' && (
              <NavLink to="/keranjang" className={link}>
                Keranjang{cartCount > 0 && <span className="ml-2 tabular-nums text-ink-3">{cartCount}</span>}
              </NavLink>
            )}
            {user ? (
              <>
                <span className="hidden px-2 text-sm text-ink-3 sm:inline">{user.name}</span>
                <button onClick={logout} className="btn-ghost">Keluar</button>
              </>
            ) : (
              <NavLink to="/masuk" className="btn-primary">Masuk</NavLink>
            )}
          </div>
        </nav>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-8">
        <Routes>
          <Route path="/" element={<Catalog />} />
          <Route path="/masuk" element={<Auth />} />
          <Route path="/keranjang" element={<Guard><Cart /></Guard>} />
          <Route path="/pesanan" element={<Guard><Orders /></Guard>} />
          <Route path="/admin" element={<Guard role="admin"><Admin /></Guard>} />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </main>
    </>
  );
}