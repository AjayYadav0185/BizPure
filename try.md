

You are a senior Laravel architect. Help me build a production-ready, multi-tenant SaaS for drinking-water jar (20L) delivery vendors in India. The main problem it solves is MISSING JARS and messy delivery tracking. Vendors lose money because jars go missing at customers' places, delivery boys don't account for jars properly, and nobody knows who is holding how many jars. The second goal is SUBSCRIPTION SCHEDULING (like coffee/milk subscription apps), so regular deliveries happen automatically without daily manual planning.

=====================================================
TECH STACK
=====================================================
- Phase 1 (build now): Laravel 11, Filament v3 (vendor admin panel), Blade + Livewire 3 + Alpine.js (customer portal), MySQL 8 or PostgreSQL, Laravel Sanctum (API), Laravel Queues + Scheduler (cron jobs).
- Phase 2 (do NOT build UI, only expose clean APIs): Flutter app for delivery boys and vendors.
- Use Service classes for all business logic (no fat controllers, no logic inside Filament resources). Every money, jar or coin change must run inside a DB transaction, use row locking (lockForUpdate) and write a ledger entry. Never update a balance without a ledger row.

=====================================================
THREE PANELS / ROLES
=====================================================
1. Super Admin panel (Filament, separate panel at /admin): me, the platform owner. Manage vendors, approve coin recharges, set coin pricing, see platform stats.
2. Vendor panel (Filament at /vendor): roles "owner" and "delivery_boy" (delivery boy sees only today's run sheet and his own entries).
3. Customer portal: zero install, no login, opened via a unique QR sticker URL /c/{portal_token} (UUID). Add rate limiting and a cap of one pending payment claim and three pending orders per customer to stop misuse.

Strict multi-tenancy: every table has vendor_id, and a global scope plus policies make sure a vendor only ever sees their own data in Filament, the API and the portal.

=====================================================
CORE MODULES
=====================================================

MODULE 1: PRODUCTS (support more than just 20L jars)
- products: vendor_id, name (20L Jar, 1L Bottle Case, Dispenser), price, is_returnable (true for jars), deposit_amount, is_active.
- Customers can have a custom price per product.

MODULE 2: JAR INVENTORY AND MISSING JAR CONTROL (most important)
- Vendor jar stock: total jars owned, in warehouse/godown, with customers, on vehicles (out for delivery), damaged, lost/written off. These numbers must always add up. Show a "Jar Reconciliation" warning if they don't.
- jar_ledger table: every jar movement is a row (delivered_full, returned_empty, loaded_on_vehicle, unloaded, damaged, lost_written_off, purchased_new, deposit_collected, deposit_refunded) with customer_id or user_id, quantity, balance_after and reference.
- Per-customer jar balance (pending_empty_jars) is updated ONLY through the JarService.
- Jar security deposit: optional deposit per jar per customer; track deposit held; refund on account closure.
- Jar limit per customer (max_jars_allowed): warn or block a new full-jar delivery if the customer is already holding too many empties.
- Jar ageing report: customers holding jars longer than X days (configurable, default 7), sorted by risk. Highlight "High Risk" customers in red on the dashboard.
- Automatic WhatsApp reminder link for customers with ageing jars ("You have 4 empty jars with you, please return them on the next delivery").
- Lost jar settlement: vendor can mark jars as lost for a customer and either charge the jar cost to the customer's due or deduct it from their deposit, with a confirm step and a ledger entry.
- Monthly jar audit mode: vendor or delivery boy does a physical count at a customer's place, enters the actual jars found, and the system shows the difference and lets the owner approve an adjustment (logged with reason).
- Customer dispute: from the portal, a customer can tap "My jar count is wrong" and enter their own count. This creates a dispute ticket for the vendor to resolve.

MODULE 3: SUBSCRIPTION SCHEDULING (like coffee/milk subscriptions)
- subscriptions table: vendor_id, customer_id, product_id, quantity_per_delivery, frequency_type (daily, alternate_days, specific_weekdays, every_n_days, weekly, monthly_dates), weekdays (JSON), interval_days, monthly_dates (JSON), preferred_slot (Morning/Evening), start_date, end_date (nullable), status (active, paused, cancelled), pause_from, pause_until.
- subscription_skips: customer or vendor can skip a single date.
- Vacation mode: pause between two dates with automatic resume.
- Cutoff time per vendor (e.g. changes for tomorrow allowed until 9 PM today).
- Daily scheduler job (runs every night): generates tomorrow's "scheduled_deliveries" for every active subscription, honouring skips, pauses, holidays and vendor off-days, and merges in pending portal orders.
- Delivery Run Sheet: tomorrow's list grouped by area/building and slot, with total jars to load per vehicle/delivery boy. Printable and available via API.
- Customer portal: customer can view the next five delivery dates, change quantity, skip a date, pause/resume and switch slot (before cutoff).
- Vendor holidays/off-days table so no deliveries are generated on those days.

MODULE 4: DELIVERIES AND DELIVERY BOY ACCOUNTABILITY
- delivery_logs: vendor_id, customer_id, scheduled_delivery_id (nullable), logged_by_user_id, product_id, full_jars_delivered, empty_jars_returned, amount_billed, amount_collected_cash, delivery_date, status (delivered, not_available, refused, skipped), notes, optional photo proof, optional GPS lat/lng (for Flutter later).
- On create, update or delete, DeliveryService must update the customer's due and jar balance and write ledger rows. Editing or deleting must correctly reverse the old effect first.
- amount_billed = full_jars × customer custom price (or product default price).
- Vehicle/trip reconciliation (daily, per delivery boy): morning "Load Out" (full jars taken), evening "Load In" (empty jars brought back, full jars unsold, cash in hand). The system compares these with that day's delivery logs and shows any shortage, e.g. "Raju: 3 jars missing, ₹200 cash short". The owner approves the day-closing.
- Cash handover: track cash collected by each delivery boy versus cash handed to the owner.

MODULE 5: CUSTOMER ORDERS (one-off reorders from the portal)
- customer_orders: vendor_id, customer_id, product_id, quantity, preferred_slot, requested_date, status (pending, fulfilled, cancelled). When fulfilled, it automatically creates a delivery_log.

MODULE 6: PAYMENTS
- UPI payments go directly to the vendor's own UPI ID via intent link: upi://pay?pa={vendor_upi}&pn={vendor_name}&am={amount}&cu=INR&tn={customer_ref}.
- payment_claims: vendor_id, customer_id, amount, upi_ref (optional), screenshot (optional), status (pending, approved, rejected), rejection_reason.
- Approving a claim reduces the customer's due. Rejecting it changes nothing and costs no coins.
- payments ledger (customer_ledger): every bill, cash collection, UPI approval, lost-jar charge and adjustment, with running balance.
- Monthly statement per customer (deliveries, jars, payments, closing due), viewable on the portal and shareable as a WhatsApp link / PDF.

MODULE 7: PREPAID COIN WALLET (my revenue model)
- New vendor gets 100 bonus coins on registration.
- Manual delivery entries by the vendor or delivery boy are always FREE (0 coins) so vendors log their full route.
- Deduct coins (atomic transaction + coin_transactions ledger) when:
  - a portal order is fulfilled: 2 coins
  - a UPI payment claim is approved: 2 coins
  - optional, configurable by super admin: automated reminder/statement messages
- Keep all coin costs in a settings table that the super admin can edit, not hardcoded.
- If coin_balance is too low, block only the coin-consuming actions with a friendly "Recharge coins" prompt. Manual logging, scheduling and jar tracking must keep working.
- Recharge flow: vendor selects a coin pack, pays to the platform UPI (or Razorpay later) and submits a recharge request with UTR. Super admin approves, coins are credited and a ledger entry is written.
- coin_transactions: vendor_id, type (signup_bonus, recharge, order_deduction, payment_deduction, message_deduction, admin_adjustment), coins_change, balance_after, reference_type, reference_id.
- Low balance alert on the dashboard when coins drop below 10.

=====================================================
VENDOR DASHBOARD (Filament widgets)
=====================================================
- Today: full jars delivered, empty jars collected, cash collected, deliveries pending vs done.
- Tomorrow's scheduled jars (from subscriptions).
- Jar health: total jars owned, with customers, in godown, damaged, lost this month, reconciliation status.
- Top 10 high-risk customers (most jars held longest).
- Total market due (₹) and top 10 defaulters.
- Delivery boy shortages pending approval.
- Coin balance with a "Top Up Coins" action.
- Pending: portal orders, payment claims, jar disputes.

=====================================================
FILAMENT RESOURCES
=====================================================
CustomerResource (actions: View/Print QR Sticker, Send WhatsApp Summary via wa.me prefilled with due and jars, Jar Audit, Mark Jars Lost, View Ledger), AreaResource, ProductResource, SubscriptionResource, ScheduledDeliveries/RunSheet page, DeliveryLogResource (fast entry form, quick-add per area), CustomerOrderResource (Fulfill Order action), PaymentClaimResource (Approve/Reject actions), JarDisputeResource, TripReconciliationResource, CoinTransactionResource (read-only), UserResource (delivery boys), Settings page (cutoff time, jar ageing days, deposit per jar, holidays).

=====================================================
CUSTOMER PORTAL (/c/{portal_token})
=====================================================
Mobile-first, very simple, Hindi + English toggle. Shows: current due, jars I am holding, deposit held, next five scheduled deliveries, last 10 deliveries, subscription controls (change quantity, skip, pause, vacation, slot), 1-tap reorder, Pay via UPI button + "I have paid" claim form, "My jar count is wrong" dispute button, monthly statement.

=====================================================
API (routes/api.php, /api/v1, Sanctum) for Phase 2 Flutter
=====================================================
POST /auth/login, POST /auth/logout, GET /me
GET /run-sheet?date= (grouped by area and slot)
GET /route/customers?area_id=
POST /deliveries, PUT /deliveries/{id}
POST /trips/load-out, POST /trips/load-in, GET /trips/today
GET /orders, POST /orders/{id}/fulfill
GET /payment-claims, POST /payment-claims/{id}/approve, POST /payment-claims/{id}/reject
POST /customers/{id}/jar-audit
GET /dashboard/summary
Use API Resources for JSON output, Form Requests for validation and consistent error responses.

=====================================================
SCHEDULED JOBS
=====================================================
- Nightly: generate tomorrow's scheduled deliveries.
- Daily: auto-resume paused subscriptions, flag ageing jars, low-coin alerts.
- Monthly: generate customer statements.

=====================================================
HOW TO DELIVER THE CODE
=====================================================
Build step by step. Wait for my "next" after each step:
Step 1: Full database schema (all migrations with indexes and foreign keys) + Eloquent models with relationships, casts, and the vendor global scope.
Step 2: Service classes: JarService, DeliveryService, SubscriptionService/Scheduler, PaymentService, CoinWalletService, TripReconciliationService, all with transactions, locking and ledgers. Include Pest feature tests for coin deduction, jar balance and delivery edit reversal.
Step 3: Customer portal (routes, Livewire components, Blade views).
Step 4: Filament vendor panel resources and dashboard widgets.
Step 5: Super admin panel + coin recharge flow.
Step 6: Sanctum API.
Step 7: Scheduled jobs, seeders with realistic Indian demo data, and full setup/deployment instructions.

Write complete, working code (no "// rest of code here" placeholders), with the file path at the top of every file.