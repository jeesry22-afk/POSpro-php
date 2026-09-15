# POSPro — PHP edition

POSPro is a server-rendered PHP application with SQLite storage. PHP renders every screen, SVG chart, and receipt, processes normal HTML forms, and keeps the current cart in the session. The application uses HTML and CSS for presentation and requires no Node.js, npm, Composer, or build step. A small JavaScript enhancement enables barcode scanning on checkout without selecting the code field; manual code entry also works without JavaScript.

## Run with XAMPP

1. Keep this project in `C:\xampp\htdocs\POS System`.
2. Start **Apache** from the XAMPP Control Panel.
3. Open **http://localhost/POS%20System/index.php**.

MySQL does not need to be started. Your existing SQLite database is reused automatically.

Alternatively, run this command from the project directory:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080 router.php
```

Then open **http://127.0.0.1:8080/index.php**. Keep the terminal open. The development server must use `router.php` to block access to private directories.

## Sign in

Use your existing account. Clearing the original sample store preserves the owner login.

A new installation opens **Set up your store**. Enter your own name, store name, email, and password to create the first manager account. It starts with no products, orders, inventory movements, or extra employees. No sample data is added when you reload the app.

The active database is `storage/database/pospro.sqlite`; backups are in `storage/backups/`. Test fixtures are used only by the isolated test suite.

## Try a checkout

1. First add your real products through **Products → Add Product**, including prices and opening stock. Review your store details and tax rate in **Settings**. Then open **POS / Checkout** and add items to the order.
2. Scan items with an Enter-sending keyboard barcode scanner anywhere on the active checkout page, or enter a product code in **Scan or enter product code**. Automatic detection recognizes codes of 3 to 50 characters, with at most 100 ms between keys and an average of at most 50 ms. Edit quantities if needed. **Update Quantities** saves the changes; quantity 0 removes an item. **Proceed to Payment** also applies the submitted quantities.
3. Enter an optional customer name and select **Proceed to Payment**.
4. Select Cash, Card, or GCash.
5. For cash, enter the amount received and click **Calculate Change**. **Use Exact Amount** fills the order total. **Complete Payment** validates the amount again before saving.
6. Complete payment, then review the receipt. The order is saved and inventory is reduced in one database transaction.

Card and GCash payments are recorded after you confirm payment on your external terminal or GCash account. POSPro requires a payment reference; it does not process electronic payments or transfer funds. For refunds, return the money externally first, then record the confirmed refund to restore inventory.

## Screens and forms

- **Dashboard:** sales charts, recent orders, and low-stock notifications.
- **POS / Checkout:** searchable catalog and a cart retained across page loads.
- **Products:** add/edit products, categories, status filters, sorting, pagination, and CSV exports.
- **Orders:** search order numbers, customers, or payment methods; view receipts and record full refunds.
- **Inventory:** current stock, reorder levels, suppliers, stock movements, and adjustments with reasons.
- **Reports:** sales totals, payment-method breakdown, top products, and CSV export.
- **Staff:** account creation, password resets, roles, and activation status.
- **Settings:** store information, tax, receipt options, accepted payment methods, and paper size.

Search and catalog filters use **Search** or **Apply** buttons. Report period controls update with one click. Staff and product editors are PHP pages. Account and notification menus use native HTML disclosure controls. The mobile menu uses HTML and CSS.

Click **Week**, **Month**, or **Year** to update charts and totals immediately. PHP determines the current calendar dates automatically; there is no date to fill in and no separate Apply step. Weeks run Monday–Sunday. Months show each calendar day, and years show twelve monthly totals. Arrow buttons open the previous or next period. **This Week**, **This Month**, or **This Year** returns to the current period. Switching periods while browsing history keeps the historical date; current views always calculate their dates on the server, including after midnight. Dashboard totals, order filters, reports, and sales exports use the selected dates in the store timezone. Empty periods show zero activity.

Charts fit their container while keeping axis labels at a readable size. **View chart data** provides exact values in an accessible table. Summary cards use clean white surfaces with softly colored icon tiles and clear supporting text. Buttons, fields, panels, tables, and icon controls share the flat blue-and-navy Checkout design language with visible hover, pressed, focus, and disabled states.

Managers manage the store; cashiers complete sales; stock associates adjust inventory. Permissions, CSRF checks, stock validation, monetary calculations, and duplicate-payment protection run on the server.

## Print receipts

**Print Receipt** opens a dedicated PHP print page. Press **Ctrl+P** (or **Cmd+P** on macOS), or use the browser’s Print menu, then choose your installed printer. Supported layouts are 58mm, 80mm, and A4. No JavaScript is needed to display or print receipts.

Save printer settings before using **Test Print**. Direct USB/ESC-POS integration and email password recovery are not configured; managers reset passwords through the Staff screen.

## Run the PHP tests

From this directory:

```powershell
C:\xampp\php\php.exe tests\run.php
```

The tests start a separate PHP server on port **8082** and submit real HTTP form requests using PHP cURL. They create an isolated database under `storage/testing/runs/` and verify that your store database remains unchanged. Previous screenshots are kept in `storage/testing/screenshots/`.

The suite covers empty installation and owner setup, calendar charts and leap years, server-rendered screens, login, CSRF, private file protection, checkout totals, stock deduction, duplicate payments, product editing, stock adjustments, settings, receipt markup, external-payment records, refunds, staff permissions, exports, sign-out, and store reset with backup and cart invalidation. It does not perform visual browser automation. The scanner keyboard tests run separately with `node tests/checkout-scanner.test.js` when Node.js is available; Node.js is not needed to run the application.

## Clear store records

To inspect the configured database without changing it:

```powershell
C:\xampp\php\php.exe scripts\empty-store.php
```

To intentionally empty the store, stop using checkout first, then run:

```powershell
C:\xampp\php\php.exe scripts\empty-store.php --confirm-empty-store
```

This creates a dated SQLite backup, removes products, orders, order items, and stock movements, removes the three original sample employees, and clears the original fictional store contact details. It preserves the owner and other accounts, their passwords, and other settings. Existing carts and pending payments are invalidated on their next request. Record IDs are not reused. The command never runs automatically.

## Project structure

```text
index.php                   Small public entry point
api.php                     Redirect for the previous API URL
router.php                  Local PHP development server routing
app/
  bootstrap.php             Loads configuration, sessions, and modules
  Http/
    controller.php          Selects the requested screen
    actions.php             Handles POST forms and redirects
    export.php              Generates CSV downloads
  Services/                 Business logic, grouped by feature
    auth.php                Sign-in
    checkout.php            Cart totals, payments, and refunds
    inventory.php           Stock adjustments
    products.php            Product creation and editing
    settings.php            Store settings
    staff.php               Staff accounts
    store.php               Dashboard and store data queries
  Support/                  Shared database, validation, and UI helpers
config/
  app.php                   Storage paths and timezone
  routes.php                Page names, titles, and template locations
database/
  schema.php                Database tables and empty-store defaults
resources/
  icons.php                 Shared SVG icon definitions
  views/
    layouts/                HTML document and shared application shell
    auth/                   Sign-in and password-help screen
    checkout/               Product selection and payment
    dashboard/              Store overview
    inventory/              Stock list and adjustments
    orders/                 Order list, receipts, and print page
    products/               Product list and editor
    reports/                Sales reporting
    settings/               Store settings screen
    staff/                  Staff list and editor
assets/
  css/
    base.css                Original visual styles and responsive rules
    app.css                 Server forms, checkout layout, navigation, and print styles
    readability.css         Existing readable type, controls, cards, and chart refinements
    receipt-success.css     Isolated completed-payment and receipt animation styles
  js/
    checkout-scanner.js     Checkout barcode detection outside the code field
    receipt-print.js        Progressive receipt-feed animation and print-dialog handoff
  images/                   Branding and product SVG artwork
storage/                    Generated files; not application source code
  database/pospro.sqlite    Active store database
  sessions/                 PHP session files and saved carts
  backups/                  Preserved database backups
  logs/                     Application and development server logs
  testing/
    runs/                   Isolated test databases, sessions, and logs
    screenshots/            Previous visual test output
tests/
  run.php                   PHP-only integration test suite
  checkout-scanner.test.js  Scanner keyboard and focus behavior checks
  fixtures.php              Checkout fixtures for isolated tests only
  reporting.php             Calendar and chart aggregation checks
scripts/
  empty-store.php           Explicit store reset with automatic backup
```

To change a screen, start in its folder under `resources/views/`. Change business rules in the matching `app/Services/` file, and change styling in `assets/css/`. Runtime files in `storage/` are generated automatically and should not be edited by hand. Their contents are excluded from version control.

PHP 8.0 or later with PDO SQLite and mbstring is required. Tests also use cURL, DOM, and `proc_open`; XAMPP provides these. PHP needs write access to `storage/`. Paths and defaults are centralized in `config/app.php`. Set `POSPRO_STORAGE_DIR` to use another runtime directory; the previous `POSPRO_DATA_DIR` override is also supported. The timezone defaults to `Asia/Manila` and can be configured with `POSPRO_TIMEZONE`. Currency is Philippine peso (PHP), displayed with ₱. Amounts are stored as integer centavos; prices, payments, receipts, charts, and CSV headers use pesos. Displayed times use Philippine time (PHT, UTC+08:00). Fonts load locally using Segoe UI, Arial, or the system sans-serif font.

Back up `storage/database/pospro.sqlite` while the store is idle. Apache must honor the included `.htaccess` files, which block HTTP access to `app/`, `config/`, `database/`, `resources/`, `storage/`, `tests/`, and `scripts/`. Other web servers need equivalent private-directory rules. Application errors go to `storage/logs/application.log`.
