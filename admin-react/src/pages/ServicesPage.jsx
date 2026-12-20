import { useEffect, useState } from 'react';
import { api } from '../api.js';

// Flattens the categories response into one row per service.
function flatten(categories) {
  const rows = [];
  for (const cat of categories || []) {
    for (const s of cat.services || []) {
      rows.push({ id: s.id, category: cat.name, name: s.name, price: s.price, mrp: s.mrp, duration: s.duration });
    }
  }
  return rows;
}

export default function ServicesPage() {
  const [rows, setRows] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [editing, setEditing] = useState(null); // { id, price }
  const [message, setMessage] = useState('');

  async function load() {
    setLoading(true);
    setError('');
    try {
      const data = await api('admin-get-services.php');
      setRows(flatten(data.categories));
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function savePrice() {
    setError('');
    setMessage('');
    const price = Number(editing.price);
    if (!Number.isFinite(price) || price < 0) {
      setError('Enter a valid price.');
      return;
    }
    try {
      const mrpRaw = editing.mrp;
      const mrp = mrpRaw === '' || mrpRaw === null || mrpRaw === undefined ? null : Number(mrpRaw);
      if (mrp !== null && (!Number.isFinite(mrp) || mrp < 0)) {
        setError('Enter a valid original price (or leave it empty).');
        return;
      }
      if (mrp !== null && mrp <= price) {
        setError('The original price should be more than the selling price.');
        return;
      }
      await api('admin-update-service.php', { method: 'POST', body: { id: editing.id, price, mrp } });
      setMessage('Price updated.');
      setEditing(null);
      await load();
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <section>
      <h2>Service prices</h2>
      <p style={{ color: '#666', fontSize: 14 }}>Set the original price (shown crossed out) and the selling price the customer pays. Leave the original price empty to show only the selling price.</p>
      {message && <p style={{ color: '#2e7d32' }}>{message}</p>}
      {error && <p style={{ color: '#c62828' }}>{error}</p>}
      {loading ? (
        <p>Loading services...</p>
      ) : (
        <div style={styles.scroll}><table style={styles.table}>
          <thead>
            <tr>
              <th style={styles.th}>Category</th>
              <th style={styles.th}>Service</th>
              <th style={styles.th}>Duration</th>
              <th style={styles.th}>Original price (Rs)</th>
              <th style={styles.th}>Selling price (Rs)</th>
              <th style={styles.th}></th>
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => (
              <tr key={r.id}>
                <td style={styles.td}>{r.category}</td>
                <td style={styles.td}>{r.name}</td>
                <td style={styles.td}>{r.duration}</td>
                <td style={styles.td}>
                  {editing && editing.id === r.id ? (
                    <input
                      type="number"
                      min="0"
                      placeholder="none"
                      value={editing.mrp ?? ''}
                      onChange={(e) => setEditing({ ...editing, mrp: e.target.value })}
                      style={{ width: 100, padding: 5 }}
                    />
                  ) : (
                    r.mrp ? <s style={{ color: '#888' }}>{r.mrp}</s> : <span style={{ color: '#aaa' }}>none</span>
                  )}
                </td>
                <td style={styles.td}>
                  {editing && editing.id === r.id ? (
                    <input
                      type="number"
                      min="0"
                      value={editing.price}
                      onChange={(e) => setEditing({ ...editing, price: e.target.value })}
                      style={{ width: 100, padding: 5 }}
                    />
                  ) : (
                    <strong>{r.price}</strong>
                  )}
                </td>
                <td style={styles.td}>
                  {editing && editing.id === r.id ? (
                    <>
                      <button style={styles.small} onClick={savePrice}>Save</button>{' '}
                      <button style={styles.small} onClick={() => setEditing(null)}>Cancel</button>
                    </>
                  ) : (
                    <button style={styles.small} onClick={() => setEditing({ id: r.id, price: r.price, mrp: r.mrp ?? '' })}>Edit prices</button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table></div>
      )}
    </section>
  );
}

const styles = {
  scroll: { overflowX: 'auto', borderRadius: 8 },
  table: { width: '100%', borderCollapse: 'collapse', background: '#fff', borderRadius: 8, overflow: 'hidden' },
  th: { textAlign: 'left', padding: '10px 12px', background: '#fafafa', borderBottom: '1px solid #eee', fontSize: 13 },
  td: { padding: '9px 12px', borderBottom: '1px solid #f0f0f0', fontSize: 14 },
  small: { padding: '5px 10px', border: '1px solid #ccc', borderRadius: 5, background: '#fff', cursor: 'pointer' },
};
