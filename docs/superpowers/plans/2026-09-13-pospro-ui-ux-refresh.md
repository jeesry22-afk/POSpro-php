# POSPro UI/UX Refresh Implementation Plan

Date: 2026-09-13
Design: `docs/superpowers/specs/2026-09-13-pospro-ui-ux-refresh-design.md`

## Objective

Refresh POSPro into a coherent, accessible, responsive item-based retail interface while preserving its blue identity and server-authoritative PHP workflows. The checkout will prioritize barcode/product-code entry and a large current order. Completed payments will open a Logic8-inspired success workspace with an animated thermal receipt and automatic browser print-dialog handoff.

## Architecture

- Keep PHP responsible for authentication, authorization, validation, cart state, payment completion, receipt content, and redirects.
- Consolidate shared visual rules in `assets/css/base.css` and screen composition in `assets/css/app.css`.
- Merge valid rules from `assets/css/readability.css`, remove its layout link, and delete the redundant stylesheet.
- Add one progressive-enhancement script, `assets/js/receipt-print.js`, loaded only for the completed-payment success state.
- Preserve a normal server-rendered print URL as the no-script fallback.
- Do not add third-party packages, frontend frameworks, email delivery, or direct printer drivers.

## Working-tree Safety

The scanner/product-code work is already present as uncommitted changes in:

- `app/Http/actions.php`
- `app/Http/controller.php`
- `app/Services/products.php`
- `resources/views/checkout/index.php`
- `resources/views/products/form.php`
- `resources/views/products/index.php`
- `assets/css/app.css`
- `assets/css/readability.css`
- `tests/run.php`

Treat these changes as the implementation baseline. Do not reset, overwrite, or discard them. Move their valid CSS into the new consolidated structure.

## Task 1: Lock the baseline and stylesheet contract

Files:

- Modify `tests/run.php`
- Modify `resources/views/layouts/document.php`
- Modify `assets/css/base.css`
- Modify `assets/css/app.css`
- Delete `assets/css/readability.css` after migration

Steps:

1. Run `C:\xampp\php\php.exe tests\run.php` and retain the passing assertion count as the baseline.
2. Add integration assertions that normal application pages load only `base.css` and `app.css`, and do not load `readability.css`.
3. Add assertions that all existing application routes remain server rendered and contain one main `h1`.
4. Move the valid readability rules into their appropriate owners instead of copying the full override sheet.
5. Remove the `readability.css` link from `resources/views/layouts/document.php`.
6. Delete `assets/css/readability.css` only after no loaded page depends on it.
7. Run the PHP suite and `git diff --check`.

Acceptance:

- The two-stylesheet ownership model is enforced by tests.
- Scanner layout rules survive the migration.
- All existing routes and business workflows still pass.

## Task 2: Establish design tokens and shared primitives

Files:

- Modify `assets/css/base.css`
- Modify `app/Support/components.php`
- Modify `resources/icons.php` only if an additional printer-state icon is required
- Modify `tests/run.php`

Steps:

1. Add semantic tokens for canvas, surfaces, text, muted text, borders, primary, success, warning, danger, focus, spacing, radii, shadows, control heights, icon sizes, z-index, and motion.
2. Replace repeated shared hex values and arbitrary dimensions with the new tokens.
3. Standardize document typography at a readable base size and apply tabular numerals to prices, totals, quantities, order identifiers, and reports.
4. Standardize buttons, icon buttons, inputs, selects, textareas, switches, tabs, badges, notices, flash messages, panels, statistic cards, tables, pagination, and empty states.
5. Ensure primary and icon controls have at least 44-by-44-pixel targets.
6. Ensure hover, pressed, focus-visible, selected, disabled, success, and danger states are visually distinct without layout-shifting transforms.
7. Add a skip-to-content link and shared styling if it is not already present.
8. Add test assertions for the skip link, accessible icon-button names on critical screens, and semantic flash roles.
9. Run the PHP suite and `git diff --check`.

Acceptance:

- Shared components have one visual definition.
- Focus is clearly visible and text/control contrast remains legible.
- No emoji or mismatched icon family is introduced.

## Task 3: Normalize the application shell and navigation

Files:

- Modify `resources/views/layouts/app.php`
- Modify `resources/views/layouts/document.php`
- Modify `assets/css/base.css`
- Modify `assets/css/app.css`
- Modify `tests/run.php`

Steps:

1. Align sidebar branding, navigation spacing, active state, footer, top bar, global search, stock notifications, and profile menu with the token system.
2. Rename global search copy from SKU to product code where applicable.
3. Keep desktop sidebar navigation and the existing checkbox-driven mobile drawer.
4. Make the scrim, open/close controls, and keyboard focus order predictable.
5. Prevent sticky top-bar content from obscuring anchored or focused controls.
6. Standardize responsive gutters and content width at phone, tablet, desktop, and wide-desktop breakpoints.
7. Test role-based navigation visibility and existing deep links.
8. Run the PHP suite.

Acceptance:

- Navigation order and active state remain consistent at every breakpoint.
- Manager-only navigation stays protected server-side.
- Mobile navigation works without JavaScript.

## Task 4: Recompose checkout for item-based retail

Files:

- Modify `resources/views/checkout/index.php`
- Modify `assets/css/app.css`
- Modify `app/Http/actions.php` only if markup changes require redirect-anchor adjustment
- Modify `tests/run.php`

Steps:

1. Add tests for Quick Add structure, visible scanner label/helper relationship, autofocus, and an empty scanner value after success or error.
2. Group the scanner heading, label, input, Add to Order action, and helper text into a compact Quick Add panel.
3. Keep catalog search visually secondary and preserve search/category filters.
4. Use merchandise terminology throughout; do not add food modifiers or restaurant concepts.
5. Standardize product cards around image, product name, product code, stock state, price, and add action.
6. Set Current Order to `clamp(380px, 38%, 560px)` on wide layouts and keep it sticky below the top bar.
7. Improve order rows with product image, name, code, line total, and quantity alignment.
8. Keep totals and Proceed to Payment visually dominant.
9. At narrow layouts, reorder the visual flow to Quick Add, Current Order, catalog search/categories, and product grid without changing logical form behavior.
10. Preserve repeated-scan increments, case-insensitive matching, unknown/inactive/out-of-stock errors, and role checks.
11. Run the PHP suite.

Acceptance:

- A cashier can scan repeatedly without selecting the field again.
- Manual product-code entry uses the same path.
- The order is easy to verify on desktop, tablet, and phone.
- Existing scanner and cart tests pass.

## Task 5: Build the completed-payment success state

Files:

- Modify `app/Http/actions.php`
- Modify `app/Http/controller.php` only if a derived success-state flag belongs there
- Modify `resources/views/orders/receipt.php`
- Modify `resources/views/layouts/document.php`
- Modify `app/Support/receipt.php` only for reusable display values, never transaction logic
- Modify `assets/css/app.css`
- Modify `tests/run.php`

Steps:

1. Add failing integration assertions that a newly completed payment redirects to/renders a success state tied to the saved order.
2. Ensure reload never re-submits payment and repeated completion tokens still cannot create duplicate orders.
3. Derive the success state from an explicit completed-payment redirect parameter and a valid loaded receipt; do not infer success from animation state.
4. Render a subdued catalog-style background and an opaque success workspace.
5. Build the left confirmation panel with Payment Successful, order number, total paid, amount received, change, New Order, and Print Receipt.
6. Build the right receipt stage with printer slot, pause/replay control, and the existing authoritative retail receipt markup.
7. Omit Email Receipt because no delivery service exists.
8. Preserve standard historical receipt/refund views when the success parameter is absent.
9. Load the print-enhancement script only for a valid completed-payment success state.
10. Test that preview, test-print, refunded, and ordinary order receipt screens do not load the enhancement.
11. Run the PHP suite.

Acceptance:

- Only a saved order can display Payment Successful.
- Refreshing or replaying cannot alter sales or stock.
- New Order returns to an empty checkout.
- Refund and historical receipt workflows remain intact.

## Task 6: Add progressive receipt animation and automatic printing

Files:

- Create `assets/js/receipt-print.js`
- Modify `resources/views/orders/receipt.php`
- Modify `assets/css/app.css`
- Modify `resources/views/orders/print.php` only if fallback wording needs alignment
- Modify `tests/run.php`

Steps:

1. Make Print Receipt a real link to the existing server-rendered print route so it works without JavaScript.
2. Add data attributes/classes that let the scoped script enhance the link without inline event handlers.
3. On activation, prevent navigation, disable duplicate activation, and start one receipt-feed cycle.
4. Animate only `transform` and opacity while clipping the receipt behind the printer slot.
5. Call `window.print()` on `animationend`, with a guarded timeout fallback if the event is lost.
6. Restore the controls after `afterprint`; also restore safely when browsers do not emit it within the fallback window.
7. Make Pause suspend the visual feed and defer printing until Resume completes the feed.
8. Make Replay run the visual feed without opening printing.
9. Under `prefers-reduced-motion: reduce`, show the fully extended receipt and open the print dialog immediately from the user activation.
10. Ensure print media renders only the receipt at configured 58mm, 80mm, or A4 size.
11. Add integration assertions that the scoped external script appears only on the success state, contains no inline handlers, and keeps a valid fallback URL.
12. Run `node --check assets/js/receipt-print.js` if Node is available; otherwise perform a syntax review without installing dependencies.
13. Run the PHP suite.

Acceptance:

- Print animation runs once per Print Receipt activation.
- Automatic system printing follows the animation.
- Cancelled printing is repeatable and never affects the order.
- Reduced-motion and no-script fallbacks remain functional.

## Task 7: Align dashboard and data-management screens

Files:

- Modify `resources/views/dashboard/index.php`
- Modify `resources/views/products/index.php`
- Modify `resources/views/orders/index.php`
- Modify `resources/views/inventory/index.php`
- Modify `resources/views/reports/index.php`
- Modify `resources/views/staff/index.php`
- Modify `assets/css/app.css`
- Modify `app/Support/components.php` only for truly shared markup
- Modify `tests/run.php`

Steps:

1. Apply one page-heading pattern and one statistic-card composition.
2. Apply one filter-toolbar pattern for search, selects, and submit actions.
3. Normalize table headers, row spacing, product identity cells, numeric alignment, statuses, actions, pagination, and empty states.
4. Preserve reporting period behavior, historical anchors, filter state, exports, and permission checks.
5. Keep chart legends visible, label currency/time periods, and retain the existing accessible table alternatives.
6. Prevent table containers from creating page-level horizontal overflow.
7. Add semantic table scopes and sortable-state semantics only where sorting actually exists.
8. Run reporting tests and the full PHP suite.

Acceptance:

- Repeated patterns look and behave the same across all data screens.
- Empty datasets remain helpful and do not invent activity.
- Exports, pagination, filters, and permissions remain unchanged.

## Task 8: Align forms, settings, authentication, payment, and ordinary receipts

Files:

- Modify `resources/views/products/form.php`
- Modify `resources/views/staff/form.php`
- Modify `resources/views/inventory/index.php`
- Modify `resources/views/settings/index.php`
- Modify `resources/views/auth/login.php`
- Modify `resources/views/checkout/payment.php`
- Modify `resources/views/orders/receipt.php`
- Modify `assets/css/app.css`
- Modify `app/Support/components.php`
- Modify `tests/run.php`

Steps:

1. Standardize labels, required states, helpers, safe old-input retention, form grids, and action bars.
2. Preserve automatic product-code generation and explain it consistently.
3. Normalize Settings section navigation, panels, switches, print setup, and final Save Changes action.
4. Align login typography and controls while retaining password-manager, paste, and autocomplete support.
5. Align payment-method selection, amount entry, change calculation, confirmation messaging, and Complete Payment hierarchy.
6. Keep refund confirmation visually destructive and spatially separated.
7. Ensure forms collapse to one column on phones and tolerate larger browser text.
8. Run the PHP suite.

Acceptance:

- All fields have visible labels and useful recovery guidance.
- Payment, settings, authentication, adjustment, staff, and product workflows retain current validation.
- No placeholder is used as the only label.

## Task 9: Responsive, accessibility, and print verification

Files:

- Modify `assets/css/base.css`
- Modify `assets/css/app.css`
- Modify affected views only when verification exposes a semantic/layout defect
- Modify `tests/run.php`

Steps:

1. Run the complete PHP integration suite.
2. Run PHP syntax checks for every modified PHP file.
3. Run `git diff --check`.
4. Inspect the main routes at wide desktop, 1280px desktop, 768px tablet, 375px phone, and phone landscape sizes.
5. Confirm no page-level horizontal overflow; table-local scrolling is allowed.
6. Keyboard-test skip link, navigation, menus, filters, scanner input, cart, payment, print controls, forms, and dialogs/confirmations.
7. Confirm visible focus is not obscured by sticky elements.
8. Verify normal text contrast, non-text control contrast, semantic states, accessible names, and logical heading order.
9. Verify reduced-motion behavior for all transitions and the receipt feed.
10. Verify 58mm, 80mm, and A4 print previews contain only the receipt.
11. Confirm stock, payment, duplicate protection, refund, reporting, export, role, and store-reset tests remain green.
12. Review the final diff for accidental changes to business logic or stored data.

Acceptance:

- All automated tests pass with no PHP warnings.
- All target viewport checks pass.
- The print interaction has accessible fallbacks.
- Existing store data remains unchanged by verification.

## Final Deliverables

- Two clearly owned production stylesheets.
- Unified shared components and responsive screen layouts.
- Item-based Quick Add/catalog/current-order checkout.
- Payment-success workspace with animated receipt and automatic browser printing.
- No-script and reduced-motion printing fallbacks.
- Updated integration coverage and a passing full regression suite.
- A concise handoff describing scanner configuration, browser-print limitations, and the future boundary for direct ESC/POS support.
