# Warkop Soeharto: Design System Master Reference

> Adapted from Monte Style Reference (`DESIGN.md`) for Warkop Soeharto self-service cafe platform (Pelanggan QR, Kasir POS, Dapur KDS, Owner/Admin Console).

**Design Read:** Multi-role self-service warkop web platform for dine-in customers and cafe staff, styled in a flat warm editorial terracotta-and-sandstone visual language, dial **ENERGY 2 / RHYTHM 2 / MOTION 1**.

## 1. Visual Direction & R-37 Adaptations

This system preserves Monte's core soul: two dominant flat surfaces (Corten terracotta `#b84b30` and Sandstone cream `#f8f4e9`), zero drop shadows, zero gradients, zero glassmorphism, serif display typography, monospace data readouts, and continuous-line coffee illustrations.

Recorded R-37 adaptations approved for operational POS, KDS, and mobile ordering:
1. **Primary CTA Hierarchy (R-11 + UI/UX Pro Max):** One primary CTA per screen uses filled Corten (`#b84b30` background, `#ffffff` text, 4.87:1 AA). Secondary and navigation actions use Monte's signature outlined pill (`1.5px solid #b84b30`, transparent fill).
2. **Structured Radius Scale (R-11):** Cards & modals `14px`, form inputs & selects `10px`, buttons/filter chips/status pills `9999px`. Photography stays square-edged (`0px`) inside framed containers.
3. **Accessible Focus Indicators (R-32 Hard Gate):** Every focusable control shows a crisp `2px solid #b84b30` outline with `2px` offset on `:focus-visible` (replacing Monte's "no focus ring" rule).
4. **WCAG AA Text Contrast (R-25 Hard Gate):** Primary body copy uses Espresso `#3e3d3a` on Sandstone (`9.8:1`). Muted helper text uses Smoke `#5c5a55` (`6.3:1`). Small interactive Corten text uses Corten Deep `#9a3a22` (`5.96:1`), while `#b84b30` is used on large display headings (24px+, `4.45:1` AA Large), borders, and filled brand bands with white text (`4.87:1`).
5. **Readable Operational Body Copy (R-06):** `DM Serif Display` is reserved for wordmark, display headlines, and queue numbers. Multi-line UI labels, menus, and tables use `Plus Jakarta Sans`. Prices, order codes, timestamps, and stock figures use `IBM Plex Mono` with `tabular-nums`.

## 2. Color Tokens

| Token | Value | Contrast Verified | Role |
|---|---|---|---|
| `--color-corten` | `#b84b30` | 4.87:1 w/ `#ffffff`, 4.45:1 Large on `#f8f4e9` | Brand hero band, filled primary CTA, outlined button borders, display headings |
| `--color-corten-deep` | `#9a3a22` | 5.96:1 on `#f8f4e9` | Hover fill, small interactive links/labels on cream |
| `--color-bordeaux` | `#5f1d1a` | 10.3:1 on `#f8f4e9` | Line-art strokes on terracotta, pressed primary CTA, critical emphasis |
| `--color-sandstone` | `#f8f4e9` | Base canvas | Primary page background across all 4 modules |
| `--color-sandstone-tint` | `#f1ead8` | Subtle surface | Table headers, active nav fill, subtle panel dividers |
| `--color-bone` | `#ffffff` | Surface level 2 | Cards, modals, forms, receipt paper surface |
| `--color-espresso` | `#3e3d3a` | 9.8:1 on `#f8f4e9` | Primary body text, headings on cards, dark badges |
| `--color-smoke` | `#5c5a55` | 6.3:1 on `#f8f4e9` | Secondary labels, captions, timestamps, helper text |
| `--color-driftwood` | `#ddd6c5` | Border hairline | 1px card borders, table dividers, input outlines |
| `--status-ok-bg` / `--status-ok-ink` | `#e7f3ec` / `#1b5e3a` | 7.2:1 | Paid, Ready, Completed, Safe Stock, Active |
| `--status-warn-bg` / `--status-warn-ink` | `#fbf0db` / `#7c4a08` | 6.4:1 | Pending Payment, Preparing, Low Stock |
| `--status-err-bg` / `--status-err-ink` | `#fae6e4` / `#8f221b` | 6.9:1 | Cancelled, Failed, Out of Stock, Inactive |

## 3. Typography & Spacing

- **Display Font:** `'DM Serif Display', Georgia, serif` (weight 400)
- **Body Font:** `'Plus Jakarta Sans', system-ui, -apple-system, sans-serif` (weights 400, 500, 600, 700)
- **Mono Font:** `'IBM Plex Mono', ui-monospace, monospace` (weights 400, 500, 600)
- **Base unit:** `4px` (`--sp-1: 4px`, `--sp-2: 8px`, `--sp-3: 12px`, `--sp-4: 16px`, `--sp-5: 20px`, `--sp-6: 24px`, `--sp-8: 32px`, `--sp-10: 40px`)
- **Touch targets:** Minimum `44px` height on all mobile and POS interactive controls.
- **No decorative emojis** in UI text; use clean semantic typography and sparse custom inline SVG icons (`aria-hidden="true"` when paired with text).

## 4. Module Blueprints (Decision-First Layouts)

### A. Portal Login (`/login`)
- **Job:** Sign in staff (Kasir, Dapur/Barista, Owner/Admin) accurately with clear role context.
- **Layout:** Two-column flat split (Corten `#b84b30` editorial brand column with lowercase `warkop soeharto` wordmark + continuous-line coffee cup SVG on left; Sandstone `#f8f4e9` login workspace on right).
- **Features:** Role selector tabs (Kasir, Dapur, Admin/Owner) that tailor helper copy and ID Staf / Username label; password visibility toggle; honest note for Admin regarding Google/reset password availability (never fake dead buttons).

### B. Pelanggan QR Self-Order (`/order/{kode_qr}` & `/order/{kode_qr}/status/{no_pesanan}`)
- **Job:** Scan table QR, confirm table info, customize food/drinks with quick option chips + notes, checkout, pay at cashier, track live preparation, receive Ready pop-up, and download receipt.
- **Mobile-first single column (`max-width: 560px`)** scaling to 2-column (menu + sticky cart panel) on desktop (`>= 1024px`):
  - Full-bleed Corten table welcome banner showing Table Number, Indoor/Outdoor area, branch name, and table QR code.
  - Sticky category filter bar (Semua + dynamic categories) and live menu search.
  - Menu cards (`14px` radius, `0px` square photo edges, price in `IBM Plex Mono`) with inline +/- quantity stepper, quick temperature/spice note chips (Panas, Dingin, Less Sugar, Tidak Pedas, Sedang, Pedas) that populate the notes field, and clear "Habis" disabled state.
  - Floating bottom cart bar on mobile -> expandable/scroll Checkout summary with customer name, order notes, explicit "Pembayaran dilakukan di Kasir (Tunai / QRIS)" banner.
  - **Status & Payment Slip Page:** Large queue ticket (`A-001`) + scannable QR code of order code + 3-step cashier payment guide (1. Datang ke kasir, 2. Tunjukkan QR / sebut kode pesanan, 3. Bayar Tunai atau QRIS) + live 3-second polling status timeline (`Menunggu Bayar` -> `Dibayar` -> `Disiapkan` -> `Siap Diambil` -> `Selesai`, plus clear `Dibatalkan` failure state) + accessible **Pop-up Modal** when status transitions to `Siap` ("Pesanan Siap Diambil, Nama Pelanggan dipanggil ke counter") + **Unduh Struk** & **Pesan Lagi** buttons once paid/completed.

### C. Kasir POS (`/kasir/dashboard`, `/kasir/pesanan/{id}/bayar`, `/kasir/pesanan/{id}/struk`, `/kasir/akun-pembayaran`, `/shift`)
- **Job:** Validate incoming QR table payments fast (Cash or Static QRIS), take walk-in orders, monitor all order statuses, and track shift & transaction history.
- **Layout:** Top flat Corten/Sandstone operational header with active Shift status pill + grouped navigation (`Kasir POS`, `Akun QRIS`, `Shift Kasir`, `Layar Dapur`).
- **Dashboard Workspaces (Tabbed / Prioritized):**
  1. **Antrean Bayar Masuk** (primary focal point: live cards/table of `menunggu_pembayaran` orders with queue code, table, customer, total, and direct `Verifikasi Bayar` CTA).
  2. **Semua Pesanan Hari Ini** (filter pills: Semua, Menunggu Bayar, Dibayar, Diproses, Siap, Selesai, Dibatalkan).
  3. **Input Walk-in POS** (2-column menu picker + live cart panel).
  4. **Riwayat Transaksi Lunas** (order code, method, total, cashier name, receipt link).
- **Payment Verification Screen:** Side-by-side itemized bill summary + interactive Tunai/QRIS Statis switcher (displays branch static QRIS image when QRIS selected, auto-fills exact total for QRIS, live change calculator for Cash) + separate Cancel Order panel with required reason.

### D. Dapur / Barista KDS & Layar TV (`/dapur/antrean`, `/antrean-tv`)
- **Job:** Process paid tickets in FIFO order, mark Ready to alert customer, recall if needed, and confirm handover.
- **Layout:** High-scannability 3-column KDS board (`Antrean Baru`, `Sedang Diproses`, `Siap Diambil`) with real-time item/order counters, payment method badge (Tunai / QRIS), entry timestamp, itemized notes, single high-contrast CTA per stage, and an accessible confirmation toast/banner ("Pesanan A-001 (Meja IN-01) diberitahu ke layar TV & HP pelanggan").
- **TV Display (`/antrean-tv`):** High-contrast split display on Espresso `#3e3d3a` & Corten `#b84b30` / Sandstone `#f8f4e9` readable from 5+ meters.

### E. Admin / Owner & Modul 4 (`/owner/*`, `/laporan*`, `/stok/*`, `/shift`)
- **Job:** Monitor daily revenue & payment split, spot top menus & peak hours, manage menu availability, control raw material stock & mutations, manage tables/QR, and manage staff accounts.
- **Unified App Shell (R-24, R-26, R-39):** Designed left sidebar (collapsible on desktop with `aria-expanded`, mobile slide-over drawer with backdrop, Escape close, and focus return) with grouped sections:
  - **Ringkasan:** Dashboard & Laporan, Audit Aktivitas
  - **Operasional:** Kelola Menu, Kategori Menu, Meja & QR, Cabang
  - **Inventori:** Bahan Baku, Monitoring Stok, Mutasi Stok, Supplier
  - **Tim & Kas:** Akun Staf, Shift Kasir
- **Charts & Data (UI/UX Pro Max §10):** Accessible horizontal SVG/CSS bar charts for **Statistik Penjualan per Jam** and **Menu Terlaris** paired with full data tables.
- **Enhanced Features (DB-compatible):** Quick toggle Tersedia/Habis on Menu, search & occupancy status (`Kosong` / `Terisi`) on Meja & QR, search & quick Aktif/Nonaktif toggle on Akun Staf, stock summary KPIs (`Total Bahan`, `Stok Menipis`, `Stok Habis`) on Bahan Baku.

## 5. Motion & Resilience

- **Dial MOTION 1:** Subtle 150ms color/border hover transitions and modal/drawer open fade only. Zero infinite pulses, zero bouncing icons, zero scroll-jacking.
- Every data view includes meaningful empty states (cause + next action), validation error summaries near fields, and responsive table/card reflow down to 375px mobile width.
