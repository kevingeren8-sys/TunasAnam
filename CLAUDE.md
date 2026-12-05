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
- Tests run on a separate PostgreSQL database named `testing` (`phpunit.xml` sets `DB_DATABASE=testing`), never on
  `tokoflow`. `RefreshDatabase` migrates it from scratch, so migrations must work on an empty database.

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
  `AdjustmentReason`, `TaxMode`, `PriceSource`, `CategoryPricing`)
- `app/Http/Controllers`: thin controllers only
- `app/Http/Requests`: all validation (Form Requests)
- `app/Services`: business logic (`StockService`, `PurchaseService`, `PricingService`,
  `CartService`, `SaleService`, `ProductService`, `SalesReportService`, `ReceivableService`, `PayableService`, `ProductAnalysisService`,
  `CustomerService`)
- `app/Support`: `Percent` (basis points), `Rupiah` (formatting), `Terbilang` (amount in words)
- `app/Console/Commands`: `CreateAdmin`
- `config/pos.php`: PPN rate, discount choices, rounding step, printed receipt header and paper width
- `resources/views`: Blade views; layouts in `layouts/`, shared partials in `partials/`,
  reusable UI in `components/` (`x-input`, `x-select`, `x-rupiah`, `x-page-header`, `x-alerts`,
  `x-avatar`, `x-daily-chart`, `x-combobox`, `x-discount-select`)
- `resources/js`: `combobox.js` (type-to-search fields), `discount-select.js` ("Isi sendiri" discounts)
- `tests/Feature`: feature tests, one per main flow

## Roles and permissions
- Login is **username + password** only (no name, no email). Usernames are lowercase
  `a-z 0-9 . _ -`, 3-30 chars, unique; login is case-insensitive.
- **admin**: everything. Dashboard, users, products, customers, suppliers, barang masuk,
  stock adjustment, void sales, all sales, PPN reports, categories, utang supplier, stok menipis,
  analisis barang. **Sets the selling prices**: at the till only an admin may pick a discount or type a
  special price (nego); that price is remembered for the customer.
- **cashier**: log in, run the till at the automatic price only (pick buyer and quantities; **no discount,
  no manual price**; may sell on credit to a customer), view products read-only, view and print own sales and
  receipts, view piutang and receive customer payments. Nothing else.
- Role is the `role` column on `users`, cast to `App\Enums\Role`.
- Enforce access on the server (`role:admin` middleware, policies, Form Request `authorize`).
  Hiding a menu item in Blade is NOT security.
- No public registration. Admins are created with `app:create-admin`; other accounts by an admin.
- Do not add a permission package (e.g. spatie) unless I ask.
- Every role-restricted route needs a feature test: allowed role gets 200, other role gets 403
  (see `tests/Feature/RoleAccessTest.php`).

## Built so far
1. Auth (username) + roles, admin user management, `app:create-admin`
2. Products: SKU (text), name, **category**, **HET** (pricelist, or the net price for net categories; set by
   the first Barang Masuk) and a general price rule. Created with SKU + name + category only: no HET, stock or cost
3. Suppliers and **Barang Masuk** (purchase invoices) with PPN masukan; replaces the old restock
4. FIFO stock batches; stock adjustment (admin) with required reason
5. Customers (name, phone, address, notes) with a discount per category and remembered prices per product;
   the address is printed on the invoice
6. Till: buyer (Umum or customer), category filter, automatic prices, previous price per line, admin-only
   discount dropdown / special price and cost per unit, "Bulatkan" rounding, checkout, receipt
7. Sales history (cashier: own; admin: all; filter by customer/date/status), void (admin)
8. Admin dashboard: per period cards (today/month/year; the week card was removed on purpose) show only the owner's view:
   omzet (what buyers paid), modal (what the shop paid suppliers for the units sold, as on the invoices, VAT included
   when the invoice had PPN; `SalesReportService::purchaseCost` / `itemModal`) and untung = omzet − modal. No tax
   figures on the cards. The daily chart ("Omzet & untung harian"), "Omzet per kategori" and Analisis barang use the
   same untung. Tax figures live only in the PPN card and "Pajak per asal barang" (`SalesReportService::bySource`:
   omzet, DPP, PPN keluaran, modal without PPN, laba setelah PPN = DPP − HPP, split by the PPN mode of the Barang
   Masuk invoice the sold FIFO batches came from, allocated so groups sum exactly to the totals); PPN masukan report per month
9. Piutang: credit sales to customers (pay part or nothing at checkout), `payments`, receivables page per
   customer (oldest unpaid invoice and its age in days), receive payments (admin and cashier), total on dashboard
10. Printed receipt for 58/80 mm thermal printers via the browser print dialog (`sales/{sale}/print`), and an
    invoice for 9,5" x 11" continuous form (2-3 ply, dot matrix; black only, no shading) at `sales/{sale}/invoice`:
    items with SKU, total in words (`App\Support\Terbilang`), paid / remaining, LUNAS (date of the last payment) or
    BELUM LUNAS, signature boxes. Same access as the receipt; never shows tax
11. Cancel a Barang Masuk invoice (admin) while its stock is untouched, then enter it again
12. Stok minimum per product (`products.min_stock`, empty = not watched, in stock units: e.g. oli 24 = 1 dus) and the
    "Stok menipis" list (admin); "Atur stok minimum" (`stock/minimum`) sets many products at once (search, category filter)
13. Utang supplier: Barang Masuk paid in full or on credit (tempo, part paid now, due date typed from the
    invoice), `supplier_payments`, payables page per supplier, pay per invoice (admin)
    Suppliers hold name, phone and address (NPWP and usual terms were removed from the forms on purpose;
    the columns `suppliers.npwp` and `payment_terms_days` are unused)
14. "Analisis barang" report (admin, read-only): fast movers over 30/90 days (units, omzet, profit, margin) and
    dead stock (stock with no sale in 60/90/180 days, stock that arrived within that window not counted yet),
    sorted by capital tied up (remaining x FIFO batch cost); dashboard shows the 90-day dead-stock capital
15. Categories (admin-managed: Aftermarket, Genuine, Ban, Oli, Aki) with their own pricing; customer discount
    per category; general price as pricelist / discount / Rupiah cut; omzet and profit per category on the dashboard

## Domain rules
- **Money** is an integer in whole Rupiah. Never use float for money (use `intdiv`-based rounding).
- **Stock** changes only through `StockService`, inside one DB transaction that locks the product row,
  updates `products.stock`, keeps `stock_batches` in sync and writes a `stock_movements` row.
  Never change stock from a controller.
- **FIFO invariant**: `products.stock` = sum of `stock_batches.remaining`. Sales take from the oldest
  batch first and record which batches they used in `sale_item_batches`; `sale_items.cost_total` is the HPP.
  A void puts units back into the exact batches they came from. Negative adjustments take from the
  oldest batch; positive adjustments add a batch at the latest batch cost.
- Movement types: `initial`, `purchase`, `sale`, `void`, `adjustment`, `purchase_cancel`.
- **Barang Masuk**: one purchase = one supplier invoice, never edited. A wrong invoice is **cancelled**
  (admin, reason required) and entered again; cancelling is only allowed while every batch of the invoice is
  untouched (`remaining` = `quantity`), takes the stock back (`purchase_cancel` movement), and drops the invoice
  from PPN masukan figures. The product HET it set is kept. Batches of a cancelled invoice are ignored for the
  adjustment cost. Supplier + invoice number is unique among invoices that are not cancelled. PPN mode per invoice:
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
  A Barang Masuk row can also create a product ("+ Produk baru": SKU + name + category, case-insensitive unique),
  inside the same transaction. For a category with a suggested markup (Aftermarket 100%) the form offers
  "Saran" HET = purchase price x (100% + markup), rounded up to Rp 1.000. The HET is required on the invoice line for a new product or a product without a HET.
  A product without a HET is not shown at the till and cannot be added to the cart or checked out; a positive
  stock adjustment needs at least one earlier batch (it is valued at the latest batch cost). Once set, the HET
  cannot be cleared on the edit form.
- **Price guard** (`PriceGuard`): when a line's DPP is below the FIFO cost of the units sold, a cashier
  cannot check out ("Harga ... perlu persetujuan admin") and an admin sees a "Cek harga" flag but may proceed.
- **Cost (modal) on screen**: never on a cashier's screen (customers can see it). The admin's device is in the
  office, so the admin's till shows per unit "Modal" = what the shop paid the supplier for those FIFO units, as on
  the invoice (VAT included when the invoice had PPN; `StockService::peekPurchasePrice`), and "selisih" = selling
  price − that. **No PPN/DPP figures at the till**: the exact profit (DPP − cost without VAT) is only in the
  dashboard and reports.
- **Categories** (`categories`, `App\Enums\CategoryPricing`): each has a pricing type, customer discount choices
  and an optional suggested markup. There is **no automatic general discount**: every new product sells at its
  pricelist (general discount 0) until the admin sets its general price. (`categories.general_discount_bp` is unused.)
  - **HET − diskon** (Aftermarket: own pricelist; Genuine: principal HET; Ban): price = HET x (100% - discount).
  - **Harga nett** (Oli incl. AHM, Aki): the product's `het` field holds the net price, the same for every buyer;
    no automatic discounts, no discount dropdown; a deal (bulk nego) is an admin's special price.
- **Pricing** (`PricingService`), highest priority first:
  1. admin special/manual price (never rounded)
  2. discount picked by an admin at the till (HET − diskon categories only)
  3. customer's remembered price, only while the product's HET (or net price) is unchanged
  4. after a HET change: the customer's last discount applied to the new HET (HET − diskon only; skipped if
     the last price was manual)
  5. the customer's discount for the product's category (`customer_category_discounts`)
  6. general price (walk-in buyer, or a customer without a discount for that category): net price, or
     HET − fixed Rupiah cut (`general_price_cut`), or HET − general discount (0 = pricelist)
  - Prices are rounded half up to whole Rupiah.
  - **All discounts are integer basis points** (`App\Support\Percent`, 3750 = 37,5%): product general
    discount, customer category discounts, discounts at the till, remembered customer prices, sale items.
    Every discount field offers the category's preset choices plus "Isi sendiri" (typed, up to 2 decimals)
    via `<x-discount-select>`.
  - Seeded choices: Aftermarket 40/42/45%, Genuine 10/15/17%, Ban 25/30%, Oli and Aki net.
    General discount choices (product page and admin at the till, walk-in buyer): `config('pos.discounts.general')`.
  - "Bulatkan" rounds unit prices **up** to the next multiple of `config('pos.rounding')` (Rp 1.000).
  - The product create form holds SKU, name and category; the edit form also the HET (net price) and minimum
    stock. The general price is set on the product page ("Harga jual umum": pricelist / diskon % / potong Rp).
  - After checkout the final unit price per product is saved in `customer_prices` for that customer, and the till
    shows it as "Sebelumnya" (with naik/turun) on that customer's next purchase.
  - Sales store a snapshot of the price; the category split in reports uses the product's current category.
- **Checkout** runs in one DB transaction: lock products, recompute prices, check stock and payment,
  create sale + sale_items (snapshot of SKU, name, HET, discount, price source, unit price), take FIFO
  batches, update remembered customer prices. Reject if stock is insufficient.
- **VAT on sales**: selling prices are VAT-inclusive. Each sale stores `dpp` and `tax_amount`
  (PPN keluaran) internally. **The receipt never shows tax.**
- **Untung** (owner's view, dashboard cards, chart, per category, Analisis barang) = omzet − modal, where omzet = what
  customers paid and modal = the invoice purchase price of the FIFO units sold. **Laba setelah PPN** (tax table only) =
  sales DPP − HPP (FIFO cost without VAT). Voided sales are excluded from all reports.
- The shop is PKP: **every sale carries PPN keluaran**, whatever supplier the goods came from. The split by
  purchase source is analysis only; never add a way to leave sales out of PPN/tax figures.
- Barang Masuk defaults to "sudah termasuk PPN" (most supplier prices include PPN); the admin can change it.
- **Piutang**: no payment methods (cash/transfer/QRIS were left out on purpose). Every amount received is a
  `payments` row (at checkout and later); `sales.balance` is what is still owed. Credit only for customers,
  never for "Umum". `sales.paid`/`change` are what was handed over at checkout. A payment received later pays
  the oldest open sales first. Omzet and PPN count on the sale date, not the payment date. A void sets the
  balance to 0 and keeps the payments, so the receipt shows what to give back.
- **Utang supplier**: every amount paid to a supplier is a `supplier_payments` row; `purchases.balance` is what
  is still owed. Payments are made **per invoice** (the owner picks invoices that fit the budget), part
  payments allowed, never above the balance. PPN masukan counts on the invoice date, not the payment date.
  Cancelling an invoice sets its balance to 0 and keeps its payments (shown so the shop asks the money back).
- The printed receipt never shows tax either.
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
1. Barcode scanning
2. Integration with the supply chain app (product/supplier data)
3. "Kirim, bayar nanti" button next to Bayar at the till (out-of-town deliveries): one click saves the sale with
   nothing paid, the whole total becomes the customer's piutang. Decided: registered customers only (never "Umum");
   admin and cashier may confirm the payment later (Piutang → Terima pembayaran). Postponed on purpose.
