# Zanini Services — UI Guidelines

Living reference for the admin design system defined in
[`public/css/admin.css`](../public/css/admin.css). Every new sub-app should
reuse these tokens and components instead of writing bespoke CSS, so the
whole hub feels like one product.

## Brand & palette

Modern SaaS palette (indigo/violet primary on neutral slate, dark sidebar):

| Token | Value | Use |
|---|---|---|
| `--admin-primary` | `#4f46e5` | Primary buttons, links, focus rings, active nav |
| `--admin-primary-hover` | `#4338ca` | Hover state for primary elements |
| `--admin-primary-soft` | `#eef2ff` | Subtle backgrounds (badges, highlights) |
| `--admin-accent-grad` | `linear-gradient(135deg, #4f46e5, #7c3aed)` | Logo mark, login hero only |
| `--admin-bg` | `#f8fafc` | Page background |
| `--admin-surface` | `#ffffff` | Cards, inputs, topbar |
| `--admin-border` | `#e2e8f0` | Borders, dividers |
| `--admin-muted` | `#64748b` | Secondary text |
| `--admin-text` | `#0f172a` | Primary text |
| `--admin-sidebar-bg` | `#0f172a` | Sidebar background (dark) |
| `--admin-success` / `--admin-warning` / `--admin-danger` | green / amber / red | Status, flash banners |

## Typography

System font stack (`-apple-system, "Segoe UI", Roboto, ...`) at
`--admin-control-font-size: 15px` base. Headings use `h1`–`h4` with tight
line-height; page titles render via `@yield('heading')` at 22px.

## Breakpoints (mobile-first)

- **Base (≤480px):** default rules target this. Single-column forms, full
  width buttons, drawer sidebar.
- **≥768px** (`admin-form-grid-2`, `cp-filters`): related form fields sit on
  one row; filter bars go horizontal.
- **≥900px** (layout breakpoint): sidebar becomes persistent (no drawer),
  topbar menu button hides, main content gets left margin.

Every new screen should be designed for ≤480px first, then progressively
enhanced — never the other way around.

## Touch targets

All interactive controls (`.admin-btn`, `.admin-input`, `.admin-select`,
`.admin-checkbox`) are at least **44px tall** (`--admin-control-height`).
`.admin-btn--sm` only reduces horizontal padding, never the height.

## Component catalog

| Class | Purpose |
|---|---|
| `.admin-card`, `.admin-card--narrow` | White bordered panel; narrow variant caps width at 480px (auth forms) |
| `.admin-btn`, `--primary`, `--ghost`, `--danger`, `--sm`, `--block` | Buttons |
| `.admin-input`, `.admin-select`, `.admin-textarea` | Form controls, 44px min height |
| `.admin-currency-input`, `.admin-currency-input__prefix`, `.admin-currency-input__field` | CAD currency field with `$` prefix + calculator-style digit mask (`data-currency-mask`). Use `@include('admin.partials.currency-input', [...])` for every money amount. |
| `.admin-form-group`, `.admin-form-grid-2`, `.admin-form-help`, `.admin-form-error` | Form layout + messaging |
| `.admin-checkbox` | Checkbox + label, 44px target |
| `.admin-table` inside `.admin-table-scroll` inside `.admin-card` | Data tables with horizontal scroll on small screens |
| `.admin-badge`, `--active`, `--archived` | Status chips |
| `.admin-flash`, `--success`, `--warning`, `--error` | Session flash banners + validation summary |
| `.cp-filters`, `.cp-filters__fields`, `.cp-filters__actions` | Filter bar with Apply/Reset in a separate actions column |
| `.admin-pagination` | Pagination links (see `resources/views/pagination/admin.blade.php`) |
| `.sr-only` | Visually hidden, screen-reader-only labels |
| `.admin-stat-grid`, `.admin-stat`, `.admin-stat__label`, `.admin-stat__value`, `--positive`/`--negative`, `.admin-stat__sub` | Dashboard KPI cards (2-col mobile, 4-col ≥640px) — see Moore Park dashboard |
| `.admin-month-nav`, `.admin-month-nav__label`, `.admin-month-nav__init`, `.mp-initialize-month` | Prev/Next month switcher; initialize-month action sits on a second row |
| `.mp-subnav`, `.mp-subnav__link`, `.is-active` | Horizontal-scroll tab navigation for a sub-app's own screens (Dashboard/Rooms/Guests/Ledger/Settings) |
| `.admin-fab-group`, `.admin-fab`, `.admin-fab--secondary` | Fixed bottom-right floating action buttons (quick-add actions on the Ledger) |
| `.admin-modal`, `__backdrop`, `__dialog`, `__header`, `__title`, `__close`, `__body` | Overlay dialogs opened by `[data-modal-open]`; see `x-admin-modal` |
| `.mp-ledger-table`, `.mp-ledger-row--*`, `.mp-ledger-status`, `.mp-ledger-status__meta`, `.mp-ledger-mark-paid` | Compact ledger rows; payment method/date sits on one line in front of the status badge |
| `.admin-badge--paid`/`--pending`/`--pending-acceptance`/`--held`/`--applied`/`--refunded`/`--occupied`/`--vacant`/`--ended` | Extra status badge colors beyond active/archived. Pending acceptance uses the primary soft/primary pair so it stays distinct from amber pending and green paid in both themes. |
| `.admin-info`, `.admin-info__button`, `.admin-info__panel` | Click-to-open help icon. Use `@include('admin.partials.info-tip', ['text' => '...'])` instead of an inline help paragraph. |

## Layout structure

Single layout at `resources/views/admin/layouts/app.blade.php`:

- Fixed topbar (`--admin-topbar-height: 60px`) with brand mark + Logout.
- Sidebar (`--admin-sidebar-width: 240px`), dark, becomes a mobile drawer
  below 900px (`data-sidebar` + `data-sidebar-toggle` +
  `data-sidebar-backdrop`, wired up in `public/js/admin.js`).
- `@yield('heading')`, `@yield('subtitle')`, `@yield('content')`,
  `@stack('head')`, `@stack('scripts')`.

Add new sub-apps to the sidebar in
`resources/views/admin/partials/sidebar.blade.php`.

## Adding a new money / amount field

Always use the shared CAD currency input — never a raw `type="number"` for money:

```blade
@include('admin.partials.currency-input', [
    'name' => 'amount',
    'id' => 'amount',
    'value' => old('amount', $model->amount ?? null),
    'required' => true,
    // 'allowEmpty' => true, // optional fields that may stay blank
])
```

Behavior (calculator-style): typing `9492` shows `$94.92`. On submit the value is normalized to a plain decimal (`94.92`) for Laravel validation. To set a value from JS (e.g. defaulting from another field), use `AdminCurrency.setValue(input, '1000.00')`.

## Adding a new sub-app / feature screen

1. Add controller under `app/Http/Controllers/Admin/`, service under
   `app/Services/` for real logic.
2. Add routes inside the existing `Route::prefix('admin')->name('admin.')`
   group in `routes/web.php`.
3. Add views under `resources/views/admin/{feature}/` that `@extends('admin.layouts.app')`.
4. Reuse the classes above — do not invent new button/input/card styles.
5. Add a sidebar link in `resources/views/admin/partials/sidebar.blade.php`.
6. Cache-bust new CSS/JS with `asset_v('css/your-file.css')` (see `app/helpers.php`).

## Book Studio tokens & components

Book Studio adds storybook preview tokens in both `:root` (light) and `[data-theme="dark"]` inside [`public/css/admin.css`](../public/css/admin.css):

| Token | Light / Dark Value | Use |
|---|---|---|
| `--bs-paper-bg` | `#fffdf6` / `#fffdf6` | Physical cream paper surface for book page fallbacks and flipbook pages |
| `--bs-paper-text` | `#1e293b` / `#1e293b` | Dark ink text rendered over cream storybook paper |
| `--bs-paper-muted` | `#64748b` / `#64748b` | Subtle paper headers, page numbers, and captions inside paper previews |
| `--bs-paper-border` | `#e5dec9` / `#d6ceb6` | Cream paper border inside page cards and flipbook spreads |
| `--bs-stage-bg` | `#e2e8f0` / `#0b1120` | Flipbook emulator reading stage backdrop |
| `--bs-spine-shadow` | `rgba(15, 23, 42, 0.22)` / `rgba(0, 0, 0, 0.45)` | Center gutter spine gradient between left/right pages in two-page spreads |

### Book Studio component classes

| Class | Purpose |
|---|---|
| `.bs-catalog-grid`, `.bs-book-card`, `.bs-code-badge`, `.bs-series-tag`, `.bs-status-badge--*` | Responsive 12-book catalog grid (1 col mobile, 2 cols ≥768px, 3 cols ≥1024px) |
| `.bs-filter-pills`, `.bs-pill`, `.bs-pill.is-active` | Series & page section filter pills (44px touch target) |
| `.bs-progress`, `.bs-progress__track`, `.bs-progress__fill`, `.is-complete` | Page upload / print-ready progress bar |
| `.bs-studio-header`, `.bs-studio-actions`, `.bs-book-jumper`, `.bs-status-form` | Studio header bar with book switcher, status form, and primary action buttons |
| `.bs-page-card`, `.bs-page-card__media`, `.bs-page-card__editor`, `.bs-page-preview` | 1:1 square page preview + inline metadata/text/prompt editor per page (1–32) |
| `.bs-dpi-badge--ok`, `--warn`, `--empty` | 300 DPI print-ready / low-res / missing artwork status indicator |
| `.bs-dropzone`, `.bs-batch-preview`, `.bs-batch-item` | Batch drag-and-drop uploader with live filename-to-page match preview |
| `.bs-flipbook-modal`, `.bs-flipbook__dialog`, `.bs-flipbook__stage`, `.bs-flipbook__spread`, `.bs-flipbook__spine` | Interactive 17-spread 1:1 square flipbook emulator (Page 1 right, 2–31 spreads, Page 32 left) |
| `.bs-pricing-grid`, `.bs-calc-layout`, `.bs-calc-results` | Lulu Direct technical spec tables and live margin calculator |
