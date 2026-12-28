'use client';

import { useState } from 'react';
import './globals.css';

function formatMoney(n) {
  return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
}

export default function Home() {
  const [page, setPage] = useState('home'); // home | login | dashboard
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const [char, setChar] = useState(null);

  const [nama, setNama] = useState('');
  const [password, setPassword] = useState('');
  const [phone, setPhone] = useState('');

  async function handleRegister(e) {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await fetch('/api/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nama, phone }),
      });
      const data = await res.json();
      if (!data.ok) {
        setError(data.error || 'Gagal daftar');
      } else {
        setChar(data.data);
        setPage('dashboard');
      }
    } catch (err) {
      setError('Gagal terhubung ke server: ' + err.message);
    }
    setLoading(false);
  }

  async function handleLogin(e) {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await fetch('/api/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nama, password }),
      });
      const data = await res.json();
      if (!data.ok) {
        setError(data.error || 'Gagal login');
      } else {
        setChar(data.data);
        setPage('dashboard');
      }
    } catch (err) {
      setError('Gagal terhubung ke server: ' + err.message);
    }
    setLoading(false);
  }

  function logout() {
    setChar(null);
    setNama('');
    setPassword('');
    setPage('home');
  }

  return (
    <div className="wrapper">
      <header>
        <img src="/logo.jpg" alt="Last Hope Roleplay" className="logo" />
        <h1>LAST HOPE <span>ROLEPLAY</span></h1>
        <p className="subtitle">Pendaftaran Karakter Whitelist</p>
      </header>

      <main>
        {page === 'dashboard' && char && (
          <div className="card">
            <div className="dash-header">
              <div className="dash-badge">{char.isNew ? '✓ Whitelist Berhasil' : '✓ Karakter Aktif'}</div>
              <h2>{char.isNew ? 'Karakter Terdaftar' : 'Dashboard Karakter'}</h2>
              <p>{char.isNew ? 'Masuk server untuk selesaikan registrasi akun' : 'Data akun kamu di Last Hope Roleplay'}</p>
            </div>

            <div className="char-profile">
              <div className="skin-wrap">
                <img
                  src={`https://assets.open.mp/assets/images/skins/${char.skin || 0}.png`}
                  alt="Skin"
                  onError={(e) => { e.target.src = 'https://assets.open.mp/assets/images/skins/0.png'; }}
                />
              </div>
              <div>
                <div className="cname">{char.nama}</div>
                <div className="clevel">Level {char.level}</div>
                <div className="cstatus">{char.isNew ? 'Whitelist Aktif' : 'Akun Aktif'}</div>
              </div>
            </div>

            <div className="stats-grid">
              <div className="stat-box">
                <div className="stat-label">💵 Uang Cash</div>
                <div className="stat-value money">{formatMoney(char.cash)}</div>
              </div>
              <div className="stat-box">
                <div className="stat-label">🏦 Uang Bank</div>
                <div className="stat-value bank">{formatMoney(char.bank)}</div>
              </div>
              <div className="stat-box">
                <div className="stat-label">🛡️ Fraksi</div>
                <div className="stat-value frac">{char.frac}</div>
              </div>
              <div className="stat-box">
                <div className="stat-label">💼 Pekerjaan</div>
                <div className="stat-value job">{char.job}</div>
              </div>
            </div>

            <p className="copy-hint">
              {char.isNew
                ? 'Masuk server dengan nama di atas, lalu register di dalam game.'
                : `Terakhir login: ${char.time}`}
            </p>
            <button className="btn btn-outline" onClick={logout}>
              {char.isNew ? 'Kembali' : 'Keluar'}
            </button>
          </div>
        )}

        {page === 'login' && (
          <div className="card">
            <h2>Login Karakter</h2>
            <p className="desc">Masuk dengan nama & password akun in-game.</p>
            {error && <div className="alert">{error}</div>}
            <form onSubmit={handleLogin}>
              <div className="form-group">
                <label>Nama Karakter</label>
                <input value={nama} onChange={(e) => setNama(e.target.value)} placeholder="Contoh: Andi_Pratama" required maxLength={24} />
              </div>
              <div className="form-group">
                <label>Password</label>
                <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} placeholder="Password akun in-game" required />
              </div>
              <button className="btn" type="submit" disabled={loading}>
                {loading ? 'Memproses...' : 'Masuk'}
              </button>
              <button type="button" className="btn btn-outline" onClick={() => { setError(''); setPage('home'); }}>
                Belum whitelist? Daftar
              </button>
            </form>
          </div>
        )}

        {page === 'home' && (
          <div className="card">
            <h2>Buat Karakter Baru</h2>
            <p className="desc">Daftarkan nama ke whitelist. Setelah itu masuk game untuk register akun.</p>
            {error && <div className="alert">{error}</div>}
            <form onSubmit={handleRegister}>
              <div className="form-group">
                <label>Nama Karakter</label>
                <input value={nama} onChange={(e) => setNama(e.target.value)} placeholder="Contoh: Andi_Pratama" required maxLength={24} />
                <small>Format wajib: Nama_Nama</small>
              </div>
              <div className="form-group">
                <label>Nomor WhatsApp <span className="optional">(opsional)</span></label>
                <input value={phone} onChange={(e) => setPhone(e.target.value)} placeholder="08xxxxxxxxxx" maxLength={15} />
              </div>
              <button className="btn" type="submit" disabled={loading}>
                {loading ? 'Memproses...' : 'Daftarkan ke Whitelist'}
              </button>
              <button type="button" className="btn btn-outline" onClick={() => { setError(''); setPage('login'); }}>
                Sudah punya akun? Login
              </button>
            </form>
          </div>
        )}
      </main>

      <footer>
        <p>Last Hope Roleplay &copy; {new Date().getFullYear()}</p>
        <p style={{ marginTop: 2, fontSize: '0.68rem', color: '#2a2a35' }}>Hanya untuk pendaftaran karakter</p>
      </footer>
    </div>
  );
}
