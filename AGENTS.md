# Zanini Services — Agent Guidelines

Guidelines for AI agents and contributors working on this codebase.

## Dark Mode Support

This application supports both light and dark themes. **All UI changes must work correctly in both themes.**

### Rules

1. **Use CSS variables for all colors.** Never hardcode color values like `#ffffff` or `rgb(...)` in your CSS. Instead, use the design tokens defined in `public/css/admin.css`:
   - `--admin-bg`, `--admin-surface`, `--admin-surface-elevated` — backgrounds
   - `--admin-text`, `--admin-muted` — text colors
   - `--admin-border` — borders and dividers
   - `--admin-primary`, `--admin-primary-hover`, `--admin-primary-soft` — brand colors
   - `--admin-success`, `--admin-success-soft`, `--admin-success-text` — success states
   - `--admin-warning`, `--admin-warning-soft`, `--admin-warning-text` — warning states
   - `--admin-danger`, `--admin-danger-soft`, `--admin-danger-text` — error/danger states
   - `--admin-neutral-soft`, `--admin-neutral-text` — neutral badge colors
   - `--admin-ledger-rent`, `--admin-ledger-expense`, `--admin-ledger-distribution` — ledger row tints

2. **Test both themes.** Before submitting any UI change:
   - Toggle between light and dark mode using the theme toggle in the top bar
   - Verify text is readable (WCAG AA contrast)
   - Verify interactive elements are visible and distinct
   - Check colored elements (badges, alerts, status indicators) are clear

3. **Include both themes in screenshots.** If you're documenting a UI change with screenshots, include screenshots in both light and dark mode.

4. **Theme-aware inline styles.** If you must use inline styles (e.g., in Blade templates), use CSS variables:
   ```blade
   <div style="color: var(--admin-muted); border: 1px solid var(--admin-border);">
   ```

### Theme Implementation

- Theme preference is stored in `localStorage` under the key `theme`
- A cookie `theme` is also set for potential server-side rendering
- First-time visitors default to their OS preference (`prefers-color-scheme`)
- The theme class `data-theme="dark"` or `data-theme="light"` is set on `<html>`
- A small inline script in `<head>` sets the theme before CSS loads to prevent flash

### Adding New Components

When adding new UI components:

1. Define colors using existing CSS variables
2. If new color variants are needed, add them to the `:root` block AND the `[data-theme="dark"]` block in `admin.css`
3. Document new tokens in `docs/UI_GUIDELINES.md`

## Security

- **No inline scripts allowed** except for the theme bootstrap script (which uses a SHA256 hash in the CSP).
- The theme bootstrap script in `app.blade.php` and `login.blade.php` is static and must not be modified without updating the hash in `config/csp.php` and `public/.htaccess`.
- All other JavaScript must go in `public/js/admin.js`.
- Don't add `'unsafe-inline'` to the script-src CSP directive.
- See `config/csp.php` for CSP configuration and hash management.

## Testing

- Run `php artisan test` to execute the full test suite (SQLite in-memory; no external DB)
- Tests requiring a database extend `IntegrationTestCase`
- Skipped or incomplete tests fail the suite (`failOnSkipped` / `failOnIncomplete` in `phpunit.xml`)
- Feature tests for UI should verify both theme states when relevant
