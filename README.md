# 3D Café POS — Offline Tablet + Bluetooth Sticker Printing

An offline-first, tablet-optimized POS for 3D Café. Built on Laravel 10, PHP 8.2+, and MySQL. Instead of conventional receipts, the POS prints individual **60 × 40 mm product stickers** for every ordered item via a Bluetooth thermal printer (OFFICOM ZJ9200 or compatible).

> **Hardware compatibility notice:** The ESC/POS driver and Web Bluetooth SPP transport are implemented against the common command subset. The ZJ9200's exact command language (ESC/POS, TSPL, or CPCL) must be confirmed by testing on the actual device. If TSPL/CPCL is required, implement a new driver against the `PrinterDriver` interface — no other POS code needs to change.

## Features

### Cashier interface
- Product categories + search, product grid, shopping cart with qty +/−.
- **Product customization**: drink size (16/18/22 oz), add-ons (Extra Shot, Whipped Cream), sugar level, ice level, special instructions.
- Order note, subtotal, discount, total, payment method (Cash / GCash / Other), cash received + change.
- Order history with **per-line and whole-order reprint** buttons and print-status badges.
- Network status (online/offline) and pending-sync counter; manual **Sync** button.

### Sticker printing (60 × 40 mm)
- One sticker per ordered unit (qty-aware: 3 drinks → 3 stickers).
- Sticker shows: 3D Café branding, product name, size, add-ons, sugar/ice/instructions, order number, date/time.
- Template is a Blade view (`resources/views/stickers/item.blade.php`) with `@page { size: 60mm 40mm; margin: 0 }` — easy to customize.
- Print-once guard via `pos_order_items.printed_at`; manual reprint bypasses the guard.

### Bluetooth printer integration
- Web Bluetooth device picker (SPP characteristic `00001101-0000-1000-8000-00805f9b34fb`).
- Save selected printer per cashier (localStorage + `/api/pos/printer`).
- ESC/POS encoder (init, bold, align, char size, cut) — mirrored in PHP (`EscPosDriver`) and JS (`printer.js`).
- Test print, disconnect handling, retry.
- Fallback to an HTTP bridge (`PRINTER_BRIDGE_URL`) or browser `window.print()` when Web Bluetooth is unavailable.

### Offline-first
- Service Worker caches the app shell (`/`, CSS, JS, manifest, logo).
- IndexedDB stores `queue` (unsynced orders), `orders` (local history), and `menu` (cached products/categories).
- Orders are persisted **before** sync attempt — survive refresh, tab close, and browser restart.
- Auto-sync on reconnect and every 30 s while online; manual Sync button.
- Retry counter (gives up after 10 attempts to avoid blocking the queue on permanently-failing orders).
- **UUID idempotency**: each order carries a client-generated UUID; the server rejects duplicates (`duplicate: true`).
- Sync logs (`sync_logs` table) record success / failed / duplicate per order.

### Backend & management
- Product + category CRUD (`/api/admin/*`, `can:manage-pos`).
- Product sizes & pricing, add-ons/modifiers (`product_sizes`, `product_modifiers`).
- Inventory (product-level stock, auto-decrement on sale, inventory movements).
- Sales reports: daily / weekly / monthly (`/api/pos/reports/{period}`).
- Printer configuration and offline synchronization logs.

## Installation

1. Clone/copy the project into your web root (e.g. `c:\xampp\htdocs\3d-cafe-pos`).
2. Copy `.env.example` to `.env` and configure:
   ```
   APP_NAME="3D Cafe POS"
   APP_URL=https://your-pos-domain   # must be HTTPS for PWA + Web Bluetooth
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=three_d_cafe_pos
   DB_USERNAME=root
   DB_PASSWORD=
   # Optional: Bluetooth print bridge (Android companion app endpoint)
   PRINTER_BRIDGE_URL=
   ```
3. Install dependencies:
   ```bash
   composer install --no-blocking
   php artisan key:generate
   php artisan migrate --seed
   ```
4. Serve the app (dev): `php artisan serve --host=0.0.0.0 --port=8000`
5. Sign in: `admin@3dcafe.local` / `ChangeMe123!` — **change this password immediately**.

> For PWA installation, service worker, and Web Bluetooth, the app **must be served over HTTPS** (localhost is exempt for development).

## Environment variables

| Variable | Purpose |
|---|---|
| `APP_URL` | HTTPS URL devices use to reach the POS. |
| `DB_*` | MySQL connection. |
| `PRINTER_BRIDGE_URL` | Optional. If set, print bytes are POSTed to this endpoint instead of Web Bluetooth (for an Android companion app). |

## Database migrations (additive — no data loss)

The following migrations were added on top of the existing schema:

| Migration | Purpose |
|---|---|
| `..._create_product_sizes_table` | Per-product size options (16/18/22 oz) with price. |
| `..._create_product_modifiers_table` | Add-ons (kind=addon) and sugar/ice presets with price. |
| `..._add_customization_to_pos_order_items_table` | `customization` (JSON) + `printed_at` (timestamp). |
| `..._add_fields_to_pos_orders_table` | `order_number` (YYMMDD-NNN), `note`, `ordered_at`. |
| `..._create_printer_configs_table` | Saved Bluetooth printer per user. |
| `..._create_sync_logs_table` | Offline sync event log (success/failed/duplicate). |

## Testing instructions

### Online order
1. Open the POS, add a product, customize (size + add-on), set qty.
2. Enter cash received ≥ total → **CHARGE & SAVE**.
3. Expected: 201 Created, order appears in History, `printed_at` stays null until a printer confirms.

### Offline order + sync
1. Stop the web server (or disconnect the tablet).
2. Create an order with cash received set.
3. Expected: "Saved offline — will sync…", pending counter increments.
4. Restart the server / reconnect.
5. Expected: pending counter drops to 0, order appears in server reports.

### Duplicate prevention
- POST the same order UUID twice → second response is `200 {"duplicate": true}` (no second sale).

### Sticker rendering
- `GET /api/pos/stickers/{order_id}` returns an HTML sheet with one `.sticker` per unit.
- Verify `@page { size: 60mm 40mm; margin: 0 }` and that product name, size, add-ons, sugar/ice, order number, and time are present.

### Reprint
- Open **History** → click **Reprint all** (whole order) or a per-item ↻ button.
- Reprint bypasses the `printed_at` guard.

### Bluetooth print
1. Click **Printer** → **Select printer** → choose the ZJ9200 from the device picker.
2. Click **Test print** — a small test sticker should print.
3. Submit an order — stickers print automatically.
4. Power off the printer mid-print → expect "Print failed" with a Retry option in History.

### ESC/POS driver
- `EscPosDriver::encode()` output must start with `\x1B\x40` (init) and end with `\x1D\x56\x00` (cut).

## Architecture notes

- **PrinterDriver interface** (`app/Services/Printing/PrinterDriver.php`): swap ESC/POS for TSPL/CPCL by implementing this interface. No other code changes needed.
- **Transport**: Web Bluetooth SPP (primary), HTTP bridge (`PRINTER_BRIDGE_URL`), or browser print (fallback).
- **Idempotency**: `pos_orders.uuid` has a unique index; duplicate syncs return the existing order.
- **Price protection**: at sync, the server recomputes `unit_price = size_price + sum(addon prices)` and rejects the order if it differs from the cached price (409 Conflict).

## Production checklist
- HTTPS with a valid certificate.
- Change the seeded admin password; create cashier accounts.
- Confirm ZJ9200 command language (ESC/POS vs TSPL/CPCL) and implement the matching driver if needed.
- Schedule database backups.
- Review and adjust seeded prices before going live.
