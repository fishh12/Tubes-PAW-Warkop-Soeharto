# Warkop Soeharto: Design Direction (Adapted from Monte)
> rust-tinted coastal morning, tailored for an Indonesian self-service warkop platform

**Theme:** light (flat two-surface architecture)
**Dial:** ENERGY 2 / RHYTHM 2 / MOTION 1

Warkop Soeharto adopts Monte Cafe's warm, tactile visual identity: a dominant Corten terracotta field (`#b84b30`) paired with Sandstone warm cream (`#f8f4e9`), crisp flat surfaces with zero drop shadows or gradients, serif display typography (`DM Serif Display` substituting Riposte), monospace data readouts (`IBM Plex Mono` substituting Apercu Mono), and continuous-line coffee illustrations.

To serve four operational roles cleanly (Pelanggan QR Mobile, Kasir POS, Dapur KDS + TV, and Owner/Admin Console) while passing WCAG AA and antislop quality gates, this adapted specification defines the exact tokens and component rules below.

## Tokens: Colors

| Name | Value | Token | Role |
|---|---|---|---|
| Corten | `#b84b30` | `--color-corten` | Brand hero band, single primary filled CTA (`#ffffff` text, 4.87:1 AA), outlined button borders, display headings (24px+) |
| Corten Deep | `#9a3a22` | `--color-corten-deep` | Primary button hover, accessible small interactive links/labels on Sandstone (5.96:1 AA) |
| Bordeaux | `#5f1d1a` | `--color-bordeaux` | Continuous-line SVG strokes on Corten fields, active press states, high-contrast emphasis |
| Sandstone | `#f8f4e9` | `--color-sandstone` | Primary canvas across all modules |
| Sandstone Tint | `#f1ead8` | `--color-sandstone-tint` | Subtle table header fill, active sidebar/tab surface, read-only field background |
| Bone | `#ffffff` | `--color-bone` | Card surfaces, forms, receipts, modal sheets (flat, 1px `#ddd6c5` border, no shadow) |
| Espresso | `#3e3d3a` | `--color-espresso` | Primary readable body ink (9.8:1 on Sandstone), dark contrast badges |
| Smoke | `#5c5a55` | `--color-smoke` | Muted helper text, secondary metadata, timestamps (6.3:1 on Sandstone) |
| Driftwood | `#ddd6c5` | `--color-driftwood` | Hairline borders, table rules, input outlines |

Operational status tokens (always paired with text labels, never color alone):
- **Ready / Paid / Safe / Active:** `#e7f3ec` fill, `#1b5e3a` ink (7.2:1)
- **Pending / Preparing / Low Stock:** `#fbf0db` fill, `#7c4a08` ink (6.4:1)
- **Cancelled / Failed / Out of Stock:** `#fae6e4` fill, `#8f221b` ink (6.9:1)

## Tokens: Typography

- **Display (`--font-display`):** `'DM Serif Display', Georgia, serif` (weight 400). Used for the lowercase `warkop soeharto` wordmark, hero titles, section headings, and large queue ticket numbers (`A-001`).
- **Body (`--font-sans`):** `'Plus Jakarta Sans', system-ui, sans-serif` (weights 400, 500, 600, 700). Used for menu descriptions, form labels, tables, buttons, and operational UI copy.
- **Data (`--font-mono`):** `'IBM Plex Mono', ui-monospace, monospace` (weights 400, 500, 600) with `font-variant-numeric: tabular-nums`. Used for prices, order codes, timestamps, table QR codes, and inventory quantities.

## Tokens: Shapes, Elevation & Focus

- **Elevation:** Flat. Zero drop shadows, zero gradients, zero glassmorphism. Hierarchy comes from surface transitions (`#b84b30` -> `#f8f4e9` -> `#ffffff`) and crisp `1px` / `1.5px` borders.
- **Radius hierarchy:**
  - Cards, panels, modals, table shells: `14px` (`--radius-card`)
  - Form inputs, selects, textareas: `10px` (`--radius-input`)
  - Primary/secondary buttons, category chips, status pills: `9999px` (`--radius-pill`)
  - Editorial menu photographs inside cards: `0px` (`--radius-photo`)
- **Primary vs Secondary Actions:** At most one filled Corten pill CTA per screen/card (`#b84b30` fill, `#ffffff` ink). All secondary actions use Monte's outlined pill (`1.5px solid #b84b30`, transparent fill, `#9a3a22` ink).
- **Focus & Touch:** Visible `:focus-visible` ring (`2px solid #b84b30`, `outline-offset: 2px`) on every interactive control; minimum `44px` touch target height on mobile and POS controls.

## Role Architecture

1. **Pelanggan (QR Meja):** Full-bleed Corten table banner -> category filter & menu cards with Panas/Dingin & Pedas quick-note chips -> sticky cart & cashier-payment checkout -> live order status slip with scannable QR code, cashier payment tutorial, live 3-second tracker, Ready-to-Pickup pop-up modal, receipt download, and cancelled/failed order state.
2. **Kasir (POS):** Operational header with live shift pill -> prioritized incoming payment verification queue (Tunai with change calculator / QRIS Statis with branch QR preview) -> All Orders status filter tab -> Walk-in POS order builder -> Today's paid transaction history & printable receipt.
3. **Dapur / Barista (KDS + TV):** 3-column FIFO board (`Antrean Baru`, `Sedang Diproses`, `Siap Diambil`) with live order/menu counts, payment method badge, itemized notes, single action per column, customer-notified confirmation toast, and high-contrast TV queue display.
4. **Owner / Admin (Operations Console):** Collapsible grouped left sidebar + mobile drawer uniting Owner Master Data (Dashboard, Cabang, Menu + quick Habis toggle, Kategori, Meja & QR + search & occupancy, Akun Staf + search & status toggle) and Modul 4 (Laporan Penjualan with hourly & top-menu charts + PDF/XLSX export, Bahan Baku inventory with stock KPIs, Mutasi Stok history, Supplier, Shift Kasir, Audit Aktivitas).

Full token file: `design-system/warkop-soeharto/tokens.css`
Master specification: `design-system/warkop-soeharto/MASTER.md`
Interactive preview: `design-system/warkop-soeharto/preview.html`
