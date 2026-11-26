# TokoFlow POS

Point-of-sale web app for a family-run **wholesale motorcycle spare-parts shop**. Two roles:
**admin** (manages everything) and **cashier** (only runs transactions). The shop is **PKP**
(VAT-registered). UI text is Indonesian.

Features are built in stages and listed under "Built so far". Items under "Roadmap" are not in
scope yet. **Do not build roadmap features unless I explicitly ask.**

## Stack
- Laravel 13 (see composer.json), PHP 8.5, PostgreSQL (database `tokoflow`)
- Blade templates, server-rendered. No SPA framework unless I ask.
- UI: a lean copy of the **Vuexy** admin template (Bootstrap 5 + SCSS via Vite). Only the core
  SCSS, vertical menu, helpers/menu JS, iconify (Tabler) icons and the auth page style are kept.
  No Tailwind. The full template lives in `~/Downloads/vuexy-admin-v10.12.1`; copy a piece from there
  only when a screen needs it.
- Tests run on SQLite in-memory (`phpunit.xml`), so `lockForUpdate` is not exercised by tests.

## Commands (verified)
- Dev server: `php artisan serve`
- Assets: `npm run build` (or `npm run dev`)
- Migrate: `php artisan migrate`
- Tests: `php artisan test`
- Format: `vendor/bin/pint`
- Create an admin (hidden password prompt): `php artisan app:create-admin`
- Sample spare parts, customers, suppliers and invoices (safe to rerun):
  `php artisan db:seed --class=SampleSparepartSeeder`

## Structure
- `app/Models`: Eloquent models and relationships
- `app/Enums`: backed enums (`Role`, `SaleStatus`, `StockMovementType`, `StockBatchSource`,
  `AdjustmentReason`, `TaxMode`, `PriceSource`)
- `app/Http/Controllers`: thin controllers only
- `app/Http/Requests`: all validation (Form Requests)
- `app/Services`: business logic (`StockService`, `PurchaseService`, `PricingService`,
  `CartService`, `SaleService`, `ProductService`, `SalesReportService`)
- `app/Console/Commands`: `CreateAdmin`
- `config/pos.php`: PPN rate, discount choices, rounding step
- `resources/views`: Blade views; layouts in `layouts/`, shared partials in `partials/`,
  reusable UI in `components/` (`x-input`, `x-select`, `x-rupiah`, `x-page-header`, `x-alerts`,
  `x-avatar`, `x-daily-chart`, `x-combobox`, `x-discount-select`)
- `resources/js`: `combobox.js` (type-to-search fields), `discount-select.js` ("Isi sendiri" discounts)
- `tests/Feature`: feature tests, one per main flow

## Roles and permissions
- Login is **username + password** only (no name, no email). Usernames are lowercase
  `a-z 0-9 . _ -`, 3-30 chars, unique; login is case-insensitive.
- **admin**: everything. Dashboard, users, products, customers, suppliers, barang masuk,
  stock adjustment, void sales, all sales, PPN reports, manual prices at the till.
- **cashier**: log in, run the till (pick buyer, pick a discount from the dropdown; **no manual
  price**), view products read-only, view own sales and receipts. Nothing else.
- Role is the `role` column on `users`, cast to `App\Enums\Role`.
- Enforce access on the server (`role:admin` middleware, policies, Form Request `authorize`).
  Hiding a menu item in Blade is NOT security.
- No public registration. Admins are created with `app:create-admin`; other accounts by an admin.
- Do not add a permission package (e.g. spatie) unless I ask.
- Every role-restricted route needs a feature test: allowed role gets 200, other role gets 403
  (see `tests/Feature/RoleAccessTest.php`).

## Built so far
1. Auth (username) + roles, admin user management, `app:create-admin`
2. Products: SKU (text), name, **HET** (pricelist, set by the first Barang Masuk) and **general discount**
   (0/25/30/35%). Created with SKU + name only: no HET, stock or cost
3. Suppliers and **Barang Masuk** (purchase invoices) with PPN masukan; replaces the old restock
4. FIFO stock batches; stock adjustment (admin) with required reason
5. Customers with a default discount (40/42/45%) and remembered prices per product
6. Till: buyer (Umum or customer), per-line discount dropdown, admin manual price,
   "Bulatkan" rounding, checkout, receipt
7. Sales history (cashier: own; admin: all; filter by customer/date/status), void (admin)
8. Admin dashboard: per period (today/week/month/year) omzet incl. PPN, DPP, PPN keluaran, HPP, laba kotor
   and margin; daily chart; PPN keluaran vs masukan; PPN masukan report per month; "Omzet per asal barang"
   (`SalesReportService::bySource`) splits a month's sales by the PPN mode of the Barang Masuk invoice the
   sold FIFO batches came from (with PPN / without PPN / other), allocated so groups sum exactly to the totals

## Domain rules
- **Money** is an integer in whole Rupiah. Never use float for money (use `intdiv`-based rounding).
- **Stock** changes only through `StockService`, inside one DB transaction that locks the product row,
  updates `products.stock`, keeps `stock_batches` in sync and writes a `stock_movements` row.
  Never change stock from a controller.
- **FIFO invariant**: `products.stock` = sum of `stock_batches.remaining`. Sales take from the oldest
  batch first and record which batches they used in `sale_item_batches`; `sale_items.cost_total` is the HPP.
  A void puts units back into the exact batches they came from. Negative adjustments take from the
  oldest batch; positive adjustments add a batch at the latest batch cost.
- Movement types: `initial`, `purchase`, `sale`, `void`, `adjustment`.
- **Barang Masuk**: one purchase = one supplier invoice, immutable once saved (no edit/delete yet;
  fix mistakes with a stock adjustment). Supplier + invoice number is unique. PPN mode per invoice:
  exclusive (PPN added on top), inclusive (split out of the price) or none. Unit cost = DPP per unit;
  PPN masukan is stored on the purchase and never added to cost. The PPN amount can be overridden to
  match the paper invoice. PPN rate comes from `config('pos.ppn_rate')` (11%).
- A purchase line is entered either as a unit price, or as **HET + supplier discount** (decimals allowed,
  e.g. 32,5%). The server recomputes unit price = HET x (100% - discount); that price is VAT-inclusive, so
  the form switches the invoice to "sudah termasuk PPN". Discounts are stored as integer basis points
  (`App\Support\Percent`, 3250 = 32,5%).
- A purchase line whose HET differs from the product's HET **updates the product HET**, so all stock
  (old batches too) sells at the new HET while each batch keeps its own cost.
- **New products**: "Tambah produk" takes only SKU + name (`products.het` is nullable). Stock and cost only
  come in through Barang Masuk (one batch per supplier invoice, so each supplier's price is its own cost).
  A Barang Masuk row can also create a product ("+ Produk baru": SKU + name, case-insensitive unique), inside
  the same transaction. The HET is required on the invoice line for a new product or a product without a HET.
  A product without a HET is not shown at the till and cannot be added to the cart or checked out; a positive
  stock adjustment needs at least one earlier batch (it is valued at the latest batch cost). Once set, the HET
  cannot be cleared on the edit form.
- **Price guard** (`PriceGuard`): when a line's DPP is below the FIFO cost of the units sold, a cashier
  cannot check out ("Harga ... perlu persetujuan admin") and an admin sees a neutral "Cek harga" flag but
  may proceed. UI text must never mention cost (modal), because customers can see the screen.
- **Pricing** (`PricingService`), highest priority first:
  1. admin manual price (never rounded)
  2. discount picked at the till
  3. customer's remembered price, only while the product's HET is unchanged
  4. after a HET change: the customer's last discount applied to the new HET
     (or the customer's default discount if the last price was manual)
  5. customer's default discount
  6. product's general discount (walk-in buyer, "Umum")
  - Price = HET x (100% - discount), rounded half up to whole Rupiah.
  - **All discounts are integer basis points** (`App\Support\Percent`, 3750 = 37,5%): product general
    discount, customer default discount, discounts at the till, remembered customer prices, sale items.
    Every discount field offers preset choices plus "Isi sendiri" (typed, up to 2 decimals) via
    `<x-discount-select>`; cashiers may type a discount too, PriceGuard still applies.
  - "Bulatkan" rounds unit prices **up** to the next multiple of `config('pos.rounding')` (Rp 1.000).
  - Preset choices: general 0/25/30/35%, customer 40/42/45% (`config('pos.discounts')`, in basis points).
  - The product create form holds only SKU and name; the edit form SKU, name and HET. The selling (general)
    discount is set separately on the product page ("Harga jual umum"); products sell at HET until then.
  - After checkout the final unit price per product is saved in `customer_prices` for that customer.
- **Checkout** runs in one DB transaction: lock products, recompute prices, check stock and payment,
  create sale + sale_items (snapshot of SKU, name, HET, discount, price source, unit price), take FIFO
  batches, update remembered customer prices. Reject if stock is insufficient.
- **VAT on sales**: selling prices are VAT-inclusive. Each sale stores `dpp` and `tax_amount`
  (PPN keluaran) internally. **The receipt never shows tax.**
- **Profit** (laba kotor) = sales DPP - HPP (FIFO cost). Omzet = what customers paid. Voided sales are
  excluded from all reports.
- The shop is PKP: **every sale carries PPN keluaran**, whatever supplier the goods came from. The split by
  purchase source is analysis only; never add a way to leave sales out of PPN/tax figures.
- Barang Masuk defaults to "sudah termasuk PPN" (most supplier prices include PPN); the admin can change it.
- A completed sale is never edited or deleted. Use `void` (admin only), which creates reversing stock
  movements.

## Lookups
- Long lists (products, suppliers, customers) are never rendered as `<select>`: use `<x-combobox>`,
  which queries `/search/products|suppliers|customers` (session-auth JSON, max 20 results). These
  lookup endpoints are the only JSON routes allowed; they are not a public API.
- Sales history is searched by typing an invoice number or customer name (`?q=`).

## Excel import/export
- Cancelled on purpose (built once, then removed at my request). Products, stock and costs are entered one
  by one through the forms, mainly Barang Masuk. Do not add Excel import/export again unless I ask.

## Conventions
- snake_case, plural table names; always use foreign keys.
- Business logic goes in Services, not controllers or Blade.
- Use Eloquent relationships and eager loading (`with()`) to avoid N+1 queries.
- Never edit a migration that has already run; add a new migration instead.
- Keep code readable and simple. Prefer clear names over comments.
- Charts: follow the dataviz method; reuse `x-daily-chart` styling (series colors are slots 1-2 of the
  validated reference palette).

## Workflow
- For anything touching the DB schema or more than 3 files: give a short plan first and wait for my approval.
- Write or update a feature test for any change to checkout, pricing, stock, purchases or role access.
- Before saying a task is done: run `php artisan test` and `vendor/bin/pint`; for UI changes also
  `npm run build` and check the page in a browser.
- Before a destructive change to the real database, take a `pg_dump` backup into
  `storage/app/private/backups/`.
- Make small, focused changes. Do not commit unless I ask.
- If a requirement is unclear, ask instead of guessing.

## Never
- Do not read or edit `.env`.
- Do not run `migrate:fresh`, `migrate:reset`, or `db:wipe`.
- Do not add Composer/npm packages without asking.
- Do not refactor unrelated code while working on a task.

## Roadmap (reference only, not yet in scope)
1. Selling-price rules per product type (genuine, oli, ban, ...) — skipped for now on purpose
2. Piutang (receivables): credit sales per customer, `payments` for partial payments, outstanding
   balance and aging report. Admin only, unless I decide cashiers may sell on credit.
3. Editing or cancelling a Barang Masuk invoice
4. Multiple payment methods (cash, transfer, QRIS)
5. Receipt printing / PDF, barcode scanning
6. Integration with the supply chain app (product/supplier data)
