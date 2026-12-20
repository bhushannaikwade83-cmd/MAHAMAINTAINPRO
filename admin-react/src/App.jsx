import { useState } from 'react';
import { getToken, setToken } from './api.js';
import Login from './pages/Login.jsx';
import ServicesPage from './pages/ServicesPage.jsx';
import BannersPage from './pages/BannersPage.jsx';
import OffersPage from './pages/OffersPage.jsx';

const PAGES = [
  { key: 'services', label: 'Service prices' },
  { key: 'banners', label: 'Home banners' },
  { key: 'offers', label: 'Offers' },
];

export default function App() {
  const [loggedIn, setLoggedIn] = useState(() => Boolean(getToken()));
  const [page, setPage] = useState('services');

  if (!loggedIn) {
    return <Login onLogin={() => setLoggedIn(true)} />;
  }

  function logout() {
    setToken(null);
    setLoggedIn(false);
  }

  return (
    <div style={styles.shell}>
      <header style={styles.header}>
        <strong>Maha Maintain Pro - Admin</strong>
        <button style={styles.linkButton} onClick={logout}>Log out</button>
      </header>
      <nav style={styles.nav}>
        {PAGES.map((p) => (
          <button
            key={p.key}
            onClick={() => setPage(p.key)}
            style={{ ...styles.navButton, ...(page === p.key ? styles.navActive : {}) }}
          >
            {p.label}
          </button>
        ))}
      </nav>
      <main style={styles.main}>
        {page === 'services' && <ServicesPage />}
        {page === 'banners' && <BannersPage />}
        {page === 'offers' && <OffersPage />}
      </main>
    </div>
  );
}

const styles = {
  shell: { fontFamily: 'system-ui, sans-serif', minHeight: '100vh', background: '#f5f5f5', color: '#222' },
  header: {
    display: 'flex', justifyContent: 'space-between', alignItems: 'center',
    background: '#f15a0b', color: '#fff', padding: '12px 20px',
  },
  linkButton: { background: 'none', border: '1px solid #fff', color: '#fff', borderRadius: 6, padding: '6px 12px', cursor: 'pointer' },
  nav: { display: 'flex', gap: 8, padding: '12px 20px', background: '#fff', borderBottom: '1px solid #ddd' },
  navButton: { border: '1px solid #ddd', background: '#fff', borderRadius: 6, padding: '8px 14px', cursor: 'pointer' },
  navActive: { background: '#f15a0b', color: '#fff', borderColor: '#f15a0b' },
  main: { padding: 20, maxWidth: 1100, margin: '0 auto' },
};
