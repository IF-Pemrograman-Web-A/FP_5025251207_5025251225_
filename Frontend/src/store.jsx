import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { api } from './api.js';

const Ctx = createContext(null);
export const useApp = () => useContext(Ctx);

export function Provider({ children }) {
  const [user, setUser] = useState(undefined); // undefined = masih memuat
  const [cartCount, setCartCount] = useState(0);
  const [toasts, setToasts] = useState([]);

  const toast = useCallback((message, type = 'ok') => {
    const id = Math.random();
    setToasts((t) => [...t, { id, message, type }]);
    setTimeout(() => setToasts((t) => t.filter((x) => x.id !== id)), 3500);
  }, []);

  const refreshCart = useCallback(async () => {
    try {
      const d = await api.get('/cart');
      setCartCount((d.items || []).reduce((s, i) => s + Number(i.quantity), 0));
    } catch {
      setCartCount(0);
    }
  }, []);

  useEffect(() => {
    api.get('/auth/me').then((d) => setUser(d.user || null)).catch(() => setUser(null));
  }, []);
  useEffect(() => {
    if (user) refreshCart();
    else setCartCount(0);
  }, [user, refreshCart]);

  return (
    <Ctx.Provider value={{ user, setUser, cartCount, refreshCart, toast }}>
      {children}
      <div className="fixed bottom-4 right-4 z-50 flex max-w-[90vw] flex-col gap-2" role="status" aria-live="polite">
        {toasts.map((t) => (
          <div key={t.id} className={`rounded-lg px-4 py-3 text-sm text-white shadow-md ${t.type === 'err' ? 'bg-danger' : 'bg-ink'}`}>
            {t.message}
          </div>
        ))}
      </div>
    </Ctx.Provider>
  );
}