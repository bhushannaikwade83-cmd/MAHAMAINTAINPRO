import { useState } from 'react';
import { api, setToken } from '../api.js';

export default function Login({ onLogin }) {
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function submit(e) {
    e.preventDefault();
    setError('');
    setBusy(true);
    try {
      const data = await api('admin-login.php', {
        method: 'POST',
        body: { username: username.trim(), password },
        auth: false,
      });
      setToken(data.token);
      onLogin();
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div style={styles.wrap}>
      <form onSubmit={submit} style={styles.card}>
        <h2 style={{ marginTop: 0 }}>Admin login</h2>
        <label style={styles.label}>Username</label>
        <input style={styles.input} value={username} onChange={(e) => setUsername(e.target.value)} autoComplete="username" required />
        <label style={styles.label}>Password</label>
        <input style={styles.input} type="password" value={password} onChange={(e) => setPassword(e.target.value)} autoComplete="current-password" required />
        {error && <p style={styles.error}>{error}</p>}
        <button style={styles.button} disabled={busy}>{busy ? 'Logging in...' : 'Log in'}</button>
      </form>
    </div>
  );
}

const styles = {
  wrap: { minHeight: '100vh', display: 'flex', alignItems: 'center', justifyContent: 'center', background: '#f5f5f5', fontFamily: 'system-ui, sans-serif' },
  card: { background: '#fff', padding: 28, borderRadius: 10, width: 320, boxShadow: '0 2px 10px rgba(0,0,0,0.08)' },
  label: { display: 'block', fontSize: 13, margin: '10px 0 4px' },
  input: { width: '100%', padding: '9px 10px', border: '1px solid #ccc', borderRadius: 6, boxSizing: 'border-box' },
  button: { marginTop: 16, width: '100%', padding: 10, background: '#f15a0b', color: '#fff', border: 0, borderRadius: 6, cursor: 'pointer', fontSize: 15 },
  error: { color: '#c62828', fontSize: 13 },
};
