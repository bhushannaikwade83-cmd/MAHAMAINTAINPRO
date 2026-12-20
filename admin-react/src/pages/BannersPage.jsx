import { useEffect, useState } from 'react';
import { api, API_BASE, getToken } from '../api.js';
import ImageCropper from '../components/ImageCropper.jsx';
import { flattenServices } from './OffersPage.jsx';

const SITE_BASE = 'https://api1.digitrixmedia.com/mahamaintainpro';

const EMPTY = { id: null, title: '', image_path: '', link_type: '', link_value: '', sort_order: 0, is_active: true };

export default function BannersPage() {
  const [banners, setBanners] = useState([]);
  const [services, setServices] = useState([]);
  const [offers, setOffers] = useState([]);
  const [form, setForm] = useState(EMPTY);
  const [loading, setLoading] = useState(true);
  const [uploading, setUploading] = useState(false);
  const [pickedFile, setPickedFile] = useState(null);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  async function load() {
    setLoading(true);
    setError('');
    try {
      const [data, s, o] = await Promise.all([
        api('admin-get-banners.php'),
        api('admin-get-services.php'),
        api('admin-get-coupons.php'),
      ]);
      setBanners(data.banners || []);
      setServices(flattenServices(s.categories));
      setOffers((o.coupons || []).filter((c) => Number(c.is_active) === 1));
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  // Uploads the picture and fills in image_path with the URL the server returns.
  // Step 1: the admin picks a picture. We check its type and size, then show the crop.
  function pickImage(file) {
    setError('');
    setMessage('');
    if (!file) return;
    if (!file.type.startsWith('image/')) {
      setError('Please choose a picture (JPEG, PNG or WebP).');
      return;
    }
    if (file.size > 15 * 1024 * 1024) {
      setError('This picture is too large (over 15 MB). Choose a smaller one.');
      return;
    }
    setPickedFile(file);
  }

  // Step 2: the cropped picture is resized in the browser (about 1000 px wide), so
  // the upload is small and never hits the server's size limit.
  async function uploadCropped(blob) {
    setPickedFile(null);
    setUploading(true);
    setError('');
    try {
      const body = new FormData();
      body.append('image', blob, 'banner.jpg');
      const response = await fetch(`${API_BASE}/admin-upload-image.php`, {
        method: 'POST',
        headers: { Authorization: `Bearer ${getToken()}` },
        body,
      });
      let data = {};
      try {
        data = await response.json();
      } catch {
        data = {};
      }
      if (response.status === 401) {
        throw new Error('Your admin session has ended. Please log in again.');
      }
      if (!response.ok || data.success === false) {
        throw new Error(data.error || `Image upload failed (${response.status}). Try again.`);
      }
      // The server returns just the file name; the app needs the full address.
      const fileName = data.image_path || '';
      setForm((f) => ({ ...f, image_path: fileName ? `${SITE_BASE}/assets/services/${fileName}` : '' }));
      setMessage('Image uploaded.');
    } catch (err) {
      setError(err.message);
    } finally {
      setUploading(false);
    }
  }

  async function save(e) {
    e.preventDefault();
    setError('');
    setMessage('');
    if (!form.title.trim() || !form.image_path) {
      setError('Title and an image are required.');
      return;
    }
    const body = {
      title: form.title.trim(),
      image_path: form.image_path,
      link_type: form.link_type || null,
      link_value: form.link_value || null,
      sort_order: Number(form.sort_order) || 0,
      is_active: form.is_active ? 1 : 0,
    };
    try {
      if (form.id) {
        await api('admin-update-banner.php', { method: 'POST', body: { id: form.id, ...body } });
        setMessage('Banner updated.');
      } else {
        await api('admin-add-banner.php', { method: 'POST', body });
        setMessage('Banner added.');
      }
      setForm(EMPTY);
      await load();
    } catch (err) {
      setError(err.message);
    }
  }

  async function remove(b) {
    if (!window.confirm(`Delete banner "${b.title}"?`)) return;
    setError('');
    try {
      await api('admin-delete-banner.php', { method: 'POST', body: { id: b.id } });
      setMessage('Banner deleted.');
      await load();
    } catch (err) {
      setError(err.message);
    }
  }

  function edit(b) {
    setForm({
      id: b.id,
      title: b.title || '',
      image_path: b.image_path || '',
      link_type: b.link_type || '',
      link_value: b.link_value || '',
      sort_order: b.sort_order ?? 0,
      is_active: Number(b.is_active) === 1,
    });
  }

  return (
    <section>
      <h2>Home banners</h2>
      <p style={{ color: '#666', fontSize: 14 }}>
        These posters show at the top of the app's home screen. If there are none, the app shows its built-in banners.
      </p>
      {message && <p style={{ color: '#2e7d32' }}>{message}</p>}
      {error && <p style={{ color: '#c62828' }}>{error}</p>}

      <form onSubmit={save} style={styles.form}>
        <strong>{form.id ? `Edit banner #${form.id}` : 'Add a banner'}</strong>
        <label style={styles.label}>Title</label>
        <input style={styles.input} value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
        <label style={styles.label}>Poster image</label>
        <input type="file" accept="image/jpeg,image/png,image/webp" disabled={uploading} onChange={(e) => { pickImage(e.target.files[0]); e.target.value = ''; }} />
        {pickedFile && (
          <ImageCropper
            file={pickedFile}
            aspect={16 / 9}
            outWidth={1000}
            onCancel={() => setPickedFile(null)}
            onDone={uploadCropped}
          />
        )}
        {form.image_path && (
          <img src={form.image_path} alt="Banner preview" style={{ width: '100%', maxWidth: 420, borderRadius: 6, marginTop: 8, display: 'block' }} />
        )}
        {uploading && <span style={{ fontSize: 13 }}> Uploading...</span>}
        {form.image_path && <div style={{ fontSize: 12, color: '#666', wordBreak: 'break-all' }}>Image: {form.image_path}</div>}
        <label style={styles.label}>When the customer taps this banner</label>
        <select style={styles.input} value={form.link_type} onChange={(e) => setForm({ ...form, link_type: e.target.value, link_value: '' })}>
          <option value="">Nothing (just show the poster)</option>
          <option value="service">Open a service</option>
          <option value="offer">Open a service with an offer applied</option>
        </select>
        {form.link_type === 'service' && (
          <>
            <label style={styles.label}>Service</label>
            <select style={styles.input} value={form.link_value} onChange={(e) => setForm({ ...form, link_value: e.target.value })}>
              <option value="">Choose a service</option>
              {services.map((s) => <option key={s.id} value={s.id}>{s.label}</option>)}
            </select>
          </>
        )}
        {form.link_type === 'offer' && (
          <>
            <label style={styles.label}>Offer (the customer gets this discount on that service)</label>
            <select style={styles.input} value={form.link_value} onChange={(e) => setForm({ ...form, link_value: e.target.value })}>
              <option value="">Choose an offer</option>
              {offers.map((o) => (
                <option key={o.id} value={o.code}>
                  {o.code}: {Number(o.discount_value)}{o.discount_type === 'percentage' ? '%' : ' Rs'} off {o.service_name || 'any service'}
                </option>
              ))}
            </select>
            {offers.length === 0 && <div style={{ fontSize: 12, color: '#c62828' }}>Create an offer first on the Offers page.</div>}
          </>
        )}
        <label style={{ fontSize: 14 }}>
          <input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Show in app
        </label>
        <div style={{ marginTop: 12 }}>
          <button style={styles.button} disabled={uploading}>{form.id ? 'Save changes' : 'Add banner'}</button>{' '}
          {form.id && <button type="button" style={styles.small} onClick={() => setForm(EMPTY)}>Cancel</button>}
        </div>
      </form>

      <h3>Current banners</h3>
      {loading ? (
        <p>Loading...</p>
      ) : banners.length === 0 ? (
        <p style={{ color: '#666' }}>No banners yet. The app is showing its built-in banners.</p>
      ) : (
        <div style={styles.scroll}><table style={styles.table}>
          <thead>
            <tr>
              <th style={styles.th}>Order</th>
              <th style={styles.th}>Title</th>
              <th style={styles.th}>Shown</th>
              <th style={styles.th}></th>
            </tr>
          </thead>
          <tbody>
            {banners.map((b) => (
              <tr key={b.id}>
                <td style={styles.td}>{b.sort_order}</td>
                <td style={styles.td}>{b.title}</td>
                <td style={styles.td}>{Number(b.is_active) === 1 ? 'Yes' : 'No'}</td>
                <td style={styles.td}>
                  <button style={styles.small} onClick={() => edit(b)}>Edit</button>{' '}
                  <button style={styles.small} onClick={() => remove(b)}>Delete</button>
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
  form: { background: '#fff', padding: 16, borderRadius: 8, maxWidth: 620, marginBottom: 24 },
  label: { display: 'block', fontSize: 13, margin: '10px 0 4px' },
  input: { width: '100%', padding: '8px 10px', border: '1px solid #ccc', borderRadius: 6, boxSizing: 'border-box' },
  row: { display: 'grid', gridTemplateColumns: '1fr 1fr 90px', gap: 10 },
  button: { padding: '9px 16px', background: '#f15a0b', color: '#fff', border: 0, borderRadius: 6, cursor: 'pointer' },
  scroll: { overflowX: 'auto', borderRadius: 8 },
  table: { width: '100%', borderCollapse: 'collapse', background: '#fff', borderRadius: 8, overflow: 'hidden' },
  th: { textAlign: 'left', padding: '10px 12px', background: '#fafafa', borderBottom: '1px solid #eee', fontSize: 13 },
  td: { padding: '9px 12px', borderBottom: '1px solid #f0f0f0', fontSize: 14 },
  small: { padding: '5px 10px', border: '1px solid #ccc', borderRadius: 5, background: '#fff', cursor: 'pointer' },
};
