import { useEffect, useRef, useState } from 'react';

// Shows the picture inside a fixed-shape frame. The admin drags it and uses the
// zoom slider to choose what part shows. "Use this crop" returns a JPEG blob
// resized to a fixed width, so the upload is small and always the same shape.
export default function ImageCropper({ file, aspect = 16 / 9, outWidth = 1000, onCancel, onDone }) {
  const [src, setSrc] = useState('');
  const [natural, setNatural] = useState(null); // {w, h}
  const [zoom, setZoom] = useState(1);
  const [pos, setPos] = useState({ x: 0, y: 0 });
  const [frameW, setFrameW] = useState(360);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const img = useRef(null);
  const drag = useRef(null);

  const frameH = frameW / aspect;

  useEffect(() => {
    const url = URL.createObjectURL(file);
    setSrc(url);
    const i = new Image();
    i.onload = () => setNatural({ w: i.naturalWidth, h: i.naturalHeight });
    i.onerror = () => setError('This picture could not be read. Try a JPEG or PNG.');
    i.src = url;
    img.current = i;
    return () => URL.revokeObjectURL(url);
  }, [file]);

  useEffect(() => {
    function fit() {
      setFrameW(Math.min(420, window.innerWidth - 60));
    }
    fit();
    window.addEventListener('resize', fit);
    return () => window.removeEventListener('resize', fit);
  }, []);

  if (!natural) {
    return <div style={styles.box}>{error || 'Loading picture...'}</div>;
  }

  // Scale that makes the picture cover the frame at the current zoom
  const base = Math.max(frameW / natural.w, frameH / natural.h);
  const scale = base * zoom;
  const drawW = natural.w * scale;
  const drawH = natural.h * scale;

  function clamp(p, dw = drawW, dh = drawH) {
    return {
      x: Math.min(0, Math.max(frameW - dw, p.x)),
      y: Math.min(0, Math.max(frameH - dh, p.y)),
    };
  }

  const current = clamp(pos);

  function changeZoom(z) {
    const nz = Number(z);
    const ns = base * nz;
    // keep the centre of the frame in the same place while zooming
    const cx = (frameW / 2 - pos.x) / scale;
    const cy = (frameH / 2 - pos.y) / scale;
    const next = { x: frameW / 2 - cx * ns, y: frameH / 2 - cy * ns };
    setZoom(nz);
    setPos(clamp(next, natural.w * ns, natural.h * ns));
  }

  function onPointerDown(e) {
    e.currentTarget.setPointerCapture(e.pointerId);
    drag.current = { x: e.clientX, y: e.clientY, start: current };
  }
  function onPointerMove(e) {
    if (!drag.current) return;
    const dx = e.clientX - drag.current.x;
    const dy = e.clientY - drag.current.y;
    setPos(clamp({ x: drag.current.start.x + dx, y: drag.current.start.y + dy }));
  }
  function onPointerUp() {
    drag.current = null;
  }

  function useCrop() {
    setBusy(true);
    setError('');
    try {
      const outH = Math.round(outWidth / aspect);
      const canvas = document.createElement('canvas');
      canvas.width = outWidth;
      canvas.height = outH;
      const ctx = canvas.getContext('2d');
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, outWidth, outH);
      // the part of the original picture that is inside the frame
      const sx = -current.x / scale;
      const sy = -current.y / scale;
      const sw = frameW / scale;
      const sh = frameH / scale;
      ctx.drawImage(img.current, sx, sy, sw, sh, 0, 0, outWidth, outH);
      canvas.toBlob(
        (blob) => {
          setBusy(false);
          if (!blob) {
            setError('Could not prepare the picture. Try another one.');
            return;
          }
          onDone(blob);
        },
        'image/jpeg',
        0.85,
      );
    } catch {
      setBusy(false);
      setError('Could not prepare the picture. Try another one.');
    }
  }

  return (
    <div style={styles.box}>
      <div style={{ fontSize: 13, color: '#555', marginBottom: 8 }}>
        Drag the picture to choose the part to show. Use the slider to zoom.
      </div>
      <div
        style={{ ...styles.frame, width: frameW, height: frameH }}
        onPointerDown={onPointerDown}
        onPointerMove={onPointerMove}
        onPointerUp={onPointerUp}
        onPointerCancel={onPointerUp}
      >
        <img
          src={src}
          alt="Preview"
          draggable={false}
          style={{ position: 'absolute', left: current.x, top: current.y, width: drawW, height: drawH, userSelect: 'none', pointerEvents: 'none' }}
        />
      </div>
      <label style={{ display: 'block', fontSize: 13, marginTop: 10 }}>
        Zoom: {zoom.toFixed(1)}x
        <input type="range" min="1" max="3" step="0.05" value={zoom} onChange={(e) => changeZoom(e.target.value)} style={{ width: '100%' }} />
      </label>
      {error && <p style={{ color: '#c62828', fontSize: 13 }}>{error}</p>}
      <div style={{ marginTop: 10, display: 'flex', gap: 8 }}>
        <button type="button" style={styles.primary} onClick={useCrop} disabled={busy}>
          {busy ? 'Preparing...' : 'Use this crop'}
        </button>
        <button type="button" style={styles.secondary} onClick={onCancel} disabled={busy}>Cancel</button>
      </div>
    </div>
  );
}

const styles = {
  box: { background: '#fff', border: '1px solid #ddd', borderRadius: 8, padding: 12, marginTop: 8 },
  frame: { position: 'relative', overflow: 'hidden', background: '#eee', borderRadius: 6, cursor: 'grab', touchAction: 'none', margin: '0 auto' },
  primary: { padding: '8px 14px', background: '#f15a0b', color: '#fff', border: 0, borderRadius: 6, cursor: 'pointer' },
  secondary: { padding: '8px 14px', background: '#fff', border: '1px solid #ccc', borderRadius: 6, cursor: 'pointer' },
};
