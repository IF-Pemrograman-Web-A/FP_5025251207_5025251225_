import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { api } from '../api.js';
import { useApp } from '../store.jsx';

export default function Auth() {
  const { setUser, toast } = useApp();
  const nav = useNavigate();
  const [mode, setMode] = useState('login');
  const [form, setForm] = useState({ name: '', email: '', password: '' });
  const [busy, setBusy] = useState(false);
  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value });

  async function submit(e) {
    e.preventDefault();
    setBusy(true);
    try {
      const d = await api.post(mode === 'login' ? '/auth/login' : '/auth/register', form);
      setUser(d.user);
      toast(`Masuk sebagai ${d.user.name}`);
      nav(d.user.role === 'admin' ? '/admin' : '/');
    } catch (err) {
      toast(err.message, 'err');
    }
    setBusy(false);
  }

  return (
    <div className="mx-auto max-w-sm">
      <h1 className="text-2xl tracking-tight">{mode === 'login' ? 'Masuk' : 'Buat akun'}</h1>
      <form onSubmit={submit} className="mt-6 space-y-4">
        {mode === 'register' && (
          <div>
            <label className="label" htmlFor="n">Nama</label>
            <input id="n" className="field" required maxLength={100} value={form.name} onChange={set('name')} />
          </div>
        )}
        <div>
          <label className="label" htmlFor="e">Email</label>
          <input id="e" type="email" className="field" required value={form.email} onChange={set('email')} />
        </div>
        <div>
          <label className="label" htmlFor="p">Password</label>
          <input id="p" type="password" className="field" required minLength={8} value={form.password} onChange={set('password')} />
        </div>
        <button className="btn-primary w-full" disabled={busy}>
          {busy ? 'Memproses' : mode === 'login' ? 'Masuk' : 'Daftar'}
        </button>
      </form>
      <button className="mt-4 text-sm text-ink-2 underline hover:text-ink" onClick={() => setMode(mode === 'login' ? 'register' : 'login')}>
        {mode === 'login' ? 'Belum punya akun? Daftar' : 'Sudah punya akun? Masuk'}
      </button>
    </div>
  );
}