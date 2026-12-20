import { useEffect, useState } from 'react';
import { api } from '../api.js';

const EMPTY = {
  id: null,
  code: '',
  description: '',
  service_id: '',
  discount_type: 'percentage',
  discount_value: '',
  min_amount: '',
  max_discount: '',
  usage_limit: '',
  valid_from: '',
  valid_until: '',
  is_active: true,
};

// Flattens the services response into a list for the service picker.
export function flattenServices(categories) {
  const list = [];
  for (const cat of categories || []) {
    for (const s of cat.services || []) {
      list.push({ id: s.id, label: `${s.name} (${cat.name})` });
    }
  }
  return list;
}

export default function OffersPage() {
  const [offers, setOffers] = useState([]);
  const [services, setServices] = useState([]);
  const [form, setForm] = useState(EMPTY);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  async function load() {
    setLoading(true);
    setError('');
    try {
      const [o, s] = await Promise.all([api('admin-get-coupons.php'), api('admin-get-services.php')]);
      setOffers(o.coupons || []);
      setServices(flattenServices(s.categories));
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function save(e) {
    e.preventDefault();
    setError('');
    setMessage('');
    try {
      await api('admin-save-coupon.php', {
        method: 'POST',
        body: {
          id: form.id,
          code: form.code,
          description: form.description,
          service_id: form.service_id || null,
          discount_type: form.discount_type,
          discount_value: form.discount_value,
          min_amount: form.min_amount || 0,
          max_discount: form.max_discount || null,
          usage_limit: form.usage_limit || null,
          valid_from: form.valid_from || null,
          valid_until: form.valid_until || null,
          is_active: form.is_active ? 1 : 0,
        },
      });
      setMessage(form.id ? 'Offer updated.' : 'Offer created.');
      setForm(EMPTY);
      await load();
    } catch (err) {
      setError(err.message);
    }
  }

  async function deleteOffer(o) {
    if (!window.confirm(`Delete offer ${o.code} permanently? This cannot be undone. Past orders keep their history.`)) return;
    setError('');
    try {
      await api('admin-delete-coupon.php', { method: 'POST', body: { id: o.id, permanent: true } });
      setMessage('Offer deleted.');
      await load();
    } catch (err) {
      setError(err.message);
    }
  }

  async function switchOff(o) {
    if (!window.confirm(`Switch off offer ${o.code}? It will stop working in the app.`)) return;
    setError('');
    try {
      await api('admin-delete-coupon.php', { method: 'POST', body: { id: o.id } });
      setMessage('Offer switched off.');
      await load();
    } catch (err) {
      setError(err.message);
    }
  }

  function edit(o) {
    setForm({
      id: o.id,
      code: o.code || '',
      description: o.description || '',
      service_id: o.service_id ? String(o.service_id) : '',
      discount_type: o.discount_type || 'percentage',
      discount_value: o.discount_value ?? '',
      min_amount: o.min_amount ?? '',
      max_discount: o.max_discount ?? '',
      usage_limit: o.usage_limit ?? '',
      valid_from: o.valid_from ? o.valid_from.slice(0, 16).replace(' ', 'T') : '',
      valid_until: o.valid_until ? o.valid_until.slice(0, 16).replace(' ', 'T') : '',
      is_active: Number(o.is_active) === 1,
    });
    window.scrollTo(0, 0);
  }

  return (
    <section>
      <h2>Offers</h2>
      <p style={{ color: '#666', fontSize: 14 }}>
        An offer applies only to the service you pick. Customers add that service to their cart and enter the code,
        or tap a banner that links to the offer.
      </p>
      {message && <p style={{ color: '#2e7d32' }}>{message}</p>}
      {error && <p style={{ color: '#c62828' }}>{error}</p>}

      <form onSubmit={save} style={styles.form}>
        <strong>{form.id ? `Edit offer ${form.code}` : 'New offer'}</strong>

        <label style={styles.label}>Offer code (what the customer types)</label>
        <input style={styles.input} value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value.toUpperCase() })} placeholder="CLEAN50" required />

        <label style={styles.label}>Service this offer is for</label>
        <select style={styles.input} value={form.service_id} onChange={(e) => setForm({ ...form, service_id: e.target.value })} required>
          <option value="">Choose a service</option>
          {services.map((s) => (
            <option key={s.id} value={s.id}>{s.label}</option>
          ))}
        </select>

        <div style={styles.row}>
          <div>
            <label style={styles.label}>Discount type</label>
            <select style={styles.input} value={form.discount_type} onChange={(e) => setForm({ ...form, discount_type: e.target.value })}>
              <option value="percentage">Percentage (%)</option>
              <option value="fixed">Fixed amount (Rs)</option>
            </select>
          </div>
          <div>
            <label style={styles.label}>Discount value</label>
            <input type="number" min="1" style={styles.input} value={form.discount_value} onChange={(e) => setForm({ ...form, discount_value: e.target.value })} required />
          </div>
          <div>
            <label style={styles.label}>Max discount (Rs, optional)</label>
            <input type="number" min="0" style={styles.input} value={form.max_discount} onChange={(e) => setForm({ ...form, max_discount: e.target.value })} />
          </div>
        </div>

        <div style={styles.row}>
          <div>
            <label style={styles.label}>Minimum service amount (Rs)</label>
            <input type="number" min="0" style={styles.input} value={form.min_amount} onChange={(e) => setForm({ ...form, min_amount: e.target.value })} />
          </div>
          <div>
            <label style={styles.label}>Uses allowed (optional)</label>
            <input type="number" min="1" style={styles.input} value={form.usage_limit} onChange={(e) => setForm({ ...form, usage_limit: e.target.value })} />
          </div>
          <div />
        </div>

        <div style={styles.row}>
          <div>
            <label style={styles.label}>Valid from</label>
            <input type="datetime-local" style={styles.input} value={form.valid_from} onChange={(e) => setForm({ ...form, valid_from: e.target.value })} />
          </div>
          <div>
            <label style={styles.label}>Valid until</label>
            <input type="datetime-local" style={styles.input} value={form.valid_until} onChange={(e) => setForm({ ...form, valid_until: e.target.value })} />
          </div>
          <div />
        </div>

        <label style={styles.label}>Note (shown to the customer)</label>
        <input style={styles.input} value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} placeholder="50% off cleaning this month" />

        <label style={{ fontSize: 14, display: 'block', marginTop: 10 }}>
          <input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Active
        </label>

        <div style={{ marginTop: 12 }}>
          <button style={styles.button}>{form.id ? 'Save changes' : 'Create offer'}</button>{' '}
          {form.id && <button type="button" style={styles.small} onClick={() => setForm(EMPTY)}>Cancel</button>}
        </div>
      </form>

      <h3>All offers</h3>
      {loading ? (
        <p>Loading...</p>
      ) : offers.length === 0 ? (
        <p style={{ color: '#666' }}>No offers yet.</p>
      ) : (
        <div style={styles.scroll}>
          <table style={styles.table}>
            <thead>
              <tr>
                <th style={styles.th}>Code</th>
                <th style={styles.th}>Service</th>
                <th style={styles.th}>Discount</th>
                <th style={styles.th}>Used</th>
                <th style={styles.th}>Status</th>
                <th style={styles.th}></th>
              </tr>
            </thead>
            <tbody>
              {offers.map((o) => (
                <tr key={o.id}>
                  <td style={styles.td}><strong>{o.code}</strong></td>
                  <td style={styles.td}>{o.service_name || 'Any service'}</td>
                  <td style={styles.td}>
                    {Number(o.discount_value)}
                    {o.discount_type === 'percentage' ? '%' : ' Rs'}
                  </td>
                  <td style={styles.td}>{o.usage_count}{o.usage_limit ? ` / ${o.usage_limit}` : ''}</td>
                  <td style={styles.td}>{Number(o.is_active) === 1 ? 'Active' : 'Off'}</td>
                  <td style={styles.td}>
                    <button style={styles.small} onClick={() => edit(o)}>Edit</button>{' '}
                    {Number(o.is_active) === 1 && <button style={styles.small} onClick={() => switchOff(o)}>Switch off</button>}{' '}
                    <button style={{ ...styles.small, color: '#c62828', borderColor: '#c62828' }} onClick={() => deleteOffer(o)}>Delete</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  );
}

const styles = {
  form: { background: '#fff', padding: 16, borderRadius: 8, maxWidth: 680, marginBottom: 24 },
  label: { display: 'block', fontSize: 13, margin: '10px 0 4px' },
  input: { width: '100%', padding: '8px 10px', border: '1px solid #ccc', borderRadius: 6, boxSizing: 'border-box' },
  row: { display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: 10 },
  button: { padding: '9px 16px', background: '#f15a0b', color: '#fff', border: 0, borderRadius: 6, cursor: 'pointer' },
  scroll: { overflowX: 'auto', borderRadius: 8 },
  table: { width: '100%', borderCollapse: 'collapse', background: '#fff', borderRadius: 8, overflow: 'hidden' },
  th: { textAlign: 'left', padding: '10px 12px', background: '#fafafa', borderBottom: '1px solid #eee', fontSize: 13 },
  td: { padding: '9px 12px', borderBottom: '1px solid #f0f0f0', fontSize: 14 },
  small: { padding: '5px 10px', border: '1px solid #ccc', borderRadius: 5, background: '#fff', cursor: 'pointer' },
};
