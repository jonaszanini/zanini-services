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
| `.admin-form-group`, `.admin-form-grid-2`, `.admin-form-help`, `.admin-form-error` | Form layout + messaging |
| `.admin-checkbox` | Checkbox + label, 44px target |
| `.admin-table` inside `.admin-table-scroll` inside `.admin-card` | Data tables with horizontal scroll on small screens |
| `.admin-badge`, `--active`, `--archived` | Status chips |
| `.admin-flash`, `--success`, `--warning`, `--error` | Session flash banners + validation summary |
| `.cp-filters`, `.cp-filters__fields`, `.cp-filters__actions` | Filter bar with Apply/Reset in a separate actions column |
| `.admin-pagination` | Pagination links (see `resources/views/pagination/admin.blade.php`) |
| `.sr-only` | Visually hidden, screen-reader-only labels |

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

## Adding a new sub-app / feature screen

1. Add controller under `app/Http/Controllers/Admin/`, service under
   `app/Services/` for real logic.
2. Add routes inside the existing `Route::prefix('admin')->name('admin.')`
   group in `routes/web.php`.
3. Add views under `resources/views/admin/{feature}/` that `@extends('admin.layouts.app')`.
4. Reuse the classes above — do not invent new button/input/card styles.
5. Add a sidebar link in `resources/views/admin/partials/sidebar.blade.php`.
6. Cache-bust new CSS/JS with `asset_v('css/your-file.css')` (see `app/helpers.php`).
