# BizPure — Phase 1 Setup Instructions

**Stack:** Laravel 11 + Filament v3 + MySQL + Sanctum (+ Livewire for the customer portal)

## 1. Prerequisites
- PHP 8.2+ (tested with PHP 8.3 via MAMP)
- Composer 2.x
- MySQL 8 (MAMP) — or SQLite for local-only dev
- Node.js + npm (optional, for Filament asset builds — already bundled)

## 2. Install & configure

```bash
# 1. Install PHP dependencies
composer install --no-interaction --prefer-dist

# 2. Generate application key (already present in .env)
php artisan key:generate

# 3. Configure .env
#    Set DB_CONNECTION=mysql and point it at your MAMP MySQL:
#      DB_HOST=127.0.0.1
#      DB_PORT=3306
#      DB_DATABASE=bizpure
#      DB_USERNAME=root
#      DB_PASSWORD=root
cp .env.example .env   # if needed
```

## 3. Start MAMP MySQL & create the database
```bash
/Applications/MAMP/bin/startMysql.sh
# wait a few seconds, then:
/Applications/MAMP/Library/bin/mysql80/bin/mysql -u root -proot -e "CREATE DATABASE IF NOT EXISTS bizpure CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

## 4. Run migrations + seed
```bash
php artisan migrate:fresh --seed
```
This creates all 8 tables and seeds:
- **Vendor:** `AquaPure Water Agency` (100 bonus coins via free onboarding)
- **Owner user:** `owner@aquapure.in` / `password` (role: `owner`) — accesses Filament panel
- **Delivery boy:** `rider@aquapure.in` / `password` (role: `delivery_boy`) — uses the API
- **Area:** `DLF Phase 3 U-Block`
- **Customers:** `Rahul Sharma` (active), `Priya Mehta` (paused)

## 5. Serve the application
```bash
php artisan serve --host=127.0.0.1 --port=8000
```

## 6. Access points

| Feature | URL | Notes |
|---------|-----|-------|
| Filament Vendor Panel (login) | `http://localhost:8000/admin/login` | Owner credentials above |
| Customer Portal (public, by QR token) | `http://localhost:8000/c/{portal_token}` | No login. Example token from seeded Rahul: check `customers.portal_token` |
| API base | `http://localhost:8000/api/v1/...` | Sanctum token auth (`Authorization: Bearer <token>`) |
| API login | `POST /api/v1/auth/login` | Returns `token` + `user` |

## 7. Phase 1 deliverables included

**Database & models** (`database/migrations/`, `app/Models/`)
- `vendors`, `users`, `areas`, `customers`, `delivery_logs`, `customer_orders`, `payment_claims`, `coin_transactions`
- Eloquent relationships, casts, and a `ScopesByVendor` global scope for strict `vendor_id` multi-tenancy
- `app/Helpers.php` — `vendorId()` / `vendor()` helpers

**Transaction services** (`app/Services/`)
- `DeliveryLogService::record()` — atomic delivery logging; auto-calculates `amount_billed` and updates `current_due_amount` + `pending_empty_jars`
- `CoinWalletService::signupBonus() / recharge() / deduct()` — atomic 2-coin deduction with ledger entries (`coin_transactions`); blocks when balance < 2

**Filament v3 Vendor Panel** (`app/Filament/`)
- `DashboardStatsWidget` — today's full/empty jars, total pending empty jars, total due, coin balance (with Top Up link)
- `CustomerResource` — table + "View/Print QR Sticker" (`vendor.qr.sticker`) + "Send WhatsApp Summary" (`wa.me`)
- `DeliveryLogResource` — fast create form; `amount_billed` auto-calculated via `DeliveryLogService`
- `CustomerOrderResource` — "Fulfill Order" action → 2-coin deduction + mark fulfilled
- `PaymentClaimResource` — "Approve Payment" → 2-coin deduction + clear customer due; "Reject"
- `VendorResource` — manage vendors (coin balance, UPI ID, jar price)

**Zero-Install Customer Portal** (`routes/web.php`, `app/Http/Controllers/CustomerPortalController.php`, `resources/views/customer/portal.blade.php`)
- `GET /c/{portal_token}` — due balance, pending empty jars, recent 10 deliveries
- Reorder Jars form → creates `customer_order` (pending)
- Pause Delivery date picker → pauses customer
- Pay via UPI button (dynamic `upi://pay` intent) + "Confirm I Have Paid" → creates `payment_claim` (pending)

**QR Sticker** (`app/Http/Controllers/QrStickerController.php`, `resources/views/vendor/qr-sticker.blade.php`)
- `GET /vendor/qr-sticker/{token}` — printable QR pointing to the customer portal (vendor-only, ownership-checked)

**Phase-2-ready API** (`routes/api.php`, Sanctum)
- `POST /api/v1/auth/login`
- `GET /api/v1/route/customers` (grouped by area, vendor-scoped)
- `POST /api/v1/deliveries` (single-tap delivery logging)
- `GET /api/v1/orders` & `POST /api/v1/orders/{id}/fulfill`

## 8. Notes
- Filament v3 login is Livewire-based (no raw POST route); log in through the browser at `/admin/login`.
- Multi-tenancy: every resource/API endpoint scopes data to `auth()->user()->vendor_id`.
- For SQLite dev instead of MySQL, set `DB_CONNECTION=sqlite` in `.env`.
