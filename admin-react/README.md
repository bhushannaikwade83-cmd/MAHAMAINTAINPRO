# MahaMaintain Pro – Admin Panel (React)

A small React admin panel for MahaMaintain Pro. It talks to the live PHP API and lets an admin:

- **Service prices** – change a service's selling price and its MRP (the crossed-out price shown in the app).
- **Home banners** – add, edit and delete the posters on the resident app's home carousel. Each banner can link to a service or to an offer. Images are cropped in the browser before upload.
- **Offers (coupons)** – create, edit, switch off, or permanently delete coupon codes. Each offer applies to one chosen service only.

This folder is only the front end. The PHP endpoints it calls live in the main project's `api/` folder and run on the live server. The panel does not run any PHP or database code itself.

## Stack

- React 18.3.1 + Vite 5.4.11 (`@vitejs/plugin-react` 4.3.4)
- No router, no UI library; plain inline styles
- Node.js 18+ recommended

## Folder layout

```
admin-react/
├── index.html
├── package.json
├── vite.config.js
└── src/
    ├── main.jsx              # React entry point
    ├── App.jsx               # Login gate, top bar, page tabs
    ├── api.js                # API_BASE, token storage, api() fetch helper
    ├── pages/
    │   ├── Login.jsx         # admin-login.php
    │   ├── ServicesPage.jsx  # service prices + MRP
    │   ├── BannersPage.jsx   # home banners (upload, crop, link, edit, delete)
    │   └── OffersPage.jsx    # offers / coupons (also exports flattenServices)
    └── components/
        └── ImageCropper.jsx  # drag + zoom crop, outputs a 1000 px wide JPEG
```

## Run it locally

```bash
cd admin-react
npm install
npm run dev
```

Vite prints a local URL (usually `http://localhost:5173`). To use a fixed port, for example 5180:

```bash
npm run dev -- --port 5180
```

Other scripts:

- `npm run build` – production build into `dist/`
- `npm run preview` – serve the built `dist/` locally

`dist/` and `node_modules/` are git-ignored.

## Configuration

The API base URL is set in `src/api.js`:

```js
export const API_BASE = 'https://api1.digitrixmedia.com/mahamaintainpro/api';
```

Change it there if the API moves. Do not hard-code it anywhere else.

## Login and sessions

- Log in with an admin account from the `admin_users` table (roles `admin` or `super_admin`). Passwords are bcrypt hashes in the database; this README does not list any credentials.
- `admin-login.php` returns a token. The token is stored in `sessionStorage` under `maha_admin_token`, so it clears when the tab closes.
- Every admin call sends `Authorization: Bearer <token>`.
- If the API returns 401, the panel logs you out and asks you to log in again.
- All API requests use `cache: 'no-store'`. The server marks normal API answers as cacheable for a day, and without this the lists could show stale data.

## API endpoints used by this panel

| Page | Endpoint | Purpose |
|---|---|---|
| Login | `admin-login.php` | Get an admin token |
| Service prices | `admin-get-services.php` | List categories and services |
| Service prices | `admin-update-service.php` | Save `price` and `mrp` for a service |
| Banners | `admin-get-banners.php` | List banners |
| Banners | `admin-upload-image.php` | Upload the cropped poster (sent as multipart `image`) |
| Banners | `admin-add-banner.php` | Create a banner |
| Banners | `admin-update-banner.php` | Edit a banner |
| Banners | `admin-delete-banner.php` | Delete a banner (`DELETE FROM banners`) |
| Offers | `admin-get-coupons.php` | List offers with the service name |
| Offers | `admin-save-coupon.php` | Create or update an offer |
| Offers | `admin-delete-coupon.php` | Switch off (`permanent` not set) or permanently delete (`permanent: true`) |

Public app endpoints that read what this panel writes:

- `get-services.php` – returns services with `price` and `mrp`, plus category image URLs
- `get-banners.php` – returns active banners, with the linked offer details attached for offer banners
- `apply-coupon.php` – checks an offer code at checkout

## Behaviour to know about

- **Delete vs switch off:**
  - Banner Delete removes the row.
  - Offer **Switch off** only sets `is_active = 0`; the offer stays in the list.
  - Offer **Delete** removes the row, but the live server must run the permanent-delete version of `admin-delete-coupon.php`. Old server copies only switch offers off.
- **Offer codes** are uppercase, 3–50 characters, using only `A–Z`, `0–9`, `_` and `-`. They must be unique.
- **Percentage offers** cannot exceed 100.
- **Images:** uploaded JPEGs are about 65 KB at 1000 px wide. Service images already on the server are 300–600 KB, which is why some first loads are slow.
- **Empty banner list:** when there are no active banners, the resident app shows promo cards for random services instead of banners.

## Deploying the API changes

The PHP files are not deployed from this repo. After changing any `admin-*.php` file, copy it to the live `mahamaintainpro/api/` folder on the server. The admin panel itself is a static build (`npm run build`) and can be hosted anywhere that serves static files, or run locally as described above.

## Related folders in this repository

- `mahamaintain/api/` – the PHP endpoints for the apps and this panel (the `admin-*.php` files live here)
- `mahamaintain/database/` – migrations and deployment notes
- `mahamaintain/` – the resident Flutter app that displays banners, services and offers
- `vendor/` – the partner Flutter app; its PHP backend is in `vendor/server/`

Status: the offer endpoints `admin-get-coupons.php`, `admin-save-coupon.php` and `admin-delete-coupon.php` are needed by the Offers page. Confirm they are in `mahamaintain/api/` on the server before using that page.

The older `mahamaintain/maha-admin-panel-working-main/` folder is an unused TanStack/Supabase admin and is not connected to this database.
