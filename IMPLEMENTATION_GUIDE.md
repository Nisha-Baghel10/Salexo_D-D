# Clinic Registration, OTP, Subscription Plans & Razorpay Payments

Implementation guide for the `dental_clinic_new` Laravel 9 project.

---

## 1. What was found in the existing project (and how it was handled)

| Existing behaviour | Decision |
|---|---|
| One `users` table and one `web` guard for every role: `role_id` 1 = Super Admin, 2 = Clinic admin, 3 = Clinic employee. Clinics log in on `/ClinicLogin` with mobile + password; Super Admin on `/login`. | Kept as is. No new guard. Subscription rules apply only to role 2 and 3. |
| `clinic` table already has `start_date`, `end_date`, `iorder_id`. Super Admin's **Order Create** button fills them (table `Clinic_order`). Every existing clinic already has dates (14-day trial or paid order). | Existing dates are **imported** into the new `clinic_subscriptions` table (type `legacy`) by a data migration, so every existing clinic keeps its current access. `clinic.start_date/end_date` are still kept up to date, so the existing **Manage Clinic** list keeps showing the correct dates. **Order Create** still works and now also writes a subscription record. |
| No migration exists for the `clinic` table (it was created outside migrations). | The new migrations only *add* columns to `clinic` and check `Schema::hasColumn` first. |
| Many clinic routes have no `auth` middleware (for example `admin/patient_appointment`, `admin/labworks`, `employee/*`). | The subscription check is added to the **web middleware group** (and not to each route). That way, every clinic page is protected, including routes without `auth`. It does nothing for guests and the Super Admin. |
| The mobile APIs (`routes/api.php`) take `clinic_id` in the request body and have no token check. | An API middleware returns **HTTP 402** for clinics without a valid subscription. It reads the clinic from the JWT (if sent) or from `clinic_id`. `/api/Cliniclogin` is not blocked. |
| The `payments` table is used for patient payments. | Subscription payments use a separate table, `clinic_payments`. |
| `razorpay/razorpay` 2.9 is already in `composer.json`. | Used directly. No new Composer package is needed. |

Pre-existing issues noticed (not changed, just for your information):

- `routes/api.php` uses `PatientTreatmentApiController`, but that file is missing, so `php artisan route:list` fails. This happened before these changes too.
- `.env` has `MAIL_FROM_ADDRESS=null`. **OTP emails cannot be sent until this is set** (see section 4).
- The APIs trust whatever `clinic_id` the caller sends. Protecting them with the JWT is recommended in the future.

---

## 2. Business rules implemented

**Free trial.** Every new clinic (self-registered after OTP verification, or added by the Super Admin) gets a free trial. It starts today and ends today + 14 days. Set the length with `SUBSCRIPTION_TRIAL_DAYS`.

**Plans** use a fixed calendar period. The Super Admin enters the start and end date, and the total days are calculated with both dates included (for example 01-04-2026 to 31-03-2027 = 365 days). Typing a number of days fills in the end date automatically.

**Dates a clinic gets when it buys or renews a plan:**

```
base  = the day after the clinic's last end date, if that date is today or later   (early renewal)
        otherwise today                                                          (expired / new)
start = the later of base and plan.start_date
end   = plan.end_date
```

- If you renew early, the remaining days are never lost. The new plan starts the day after the current one ends.
- After expiry, the new plan starts on the payment date, or on the plan's start date if that is later.
- If a plan would give a clinic 0 days (because its current access already covers the whole plan period), that plan is hidden for that clinic.
- Before paying, the payment page shows the exact dates the clinic will get ("You will get").

**Statuses**, calculated live from the dates:

| Status | Meaning |
|---|---|
| Active | Has access today and has more than `SUBSCRIPTION_EXPIRING_SOON_DAYS` (default 7) days left |
| Expiring Soon | Has access today, with 7 or fewer days left (renewals already bought are counted) |
| Expired | Had a subscription before, but none covers today |
| Pending Payment | Never had access, or the latest attempt is an unfinished Razorpay order |
| Payment Failed | The latest payment attempt failed |

**Who is blocked:** clinic admin and employees of a clinic with no valid subscription. They can still open **My Subscription**, pay, and log out. Employees can see the status but cannot pay.

---

## 3. Database changes

Run **either** the migrations (recommended) **or** the SQL file, not both. Take a backup first.

```bash
php artisan migrate
```

| Migration | Purpose |
|---|---|
| `2026_11_20_000001_create_plans_table` | Plans: name, price, start/end date, duration_days, status |
| `2026_11_20_000002_add_registration_columns_to_clinic_table` | Adds `is_verified` (default 1, so existing clinics are unaffected), `email_verified_at` and `registration_source` to `clinic` |
| `2026_11_20_000003_create_clinic_otp_verifications_table` | OTP hash, channel (`email` now, `whatsapp` later), expiry, attempts |
| `2026_11_20_000004_create_clinic_subscriptions_table` | Complete subscription and renewal history |
| `2026_11_20_000005_create_clinic_payments_table` | Razorpay transactions and billing details. The order id and payment id are **unique**, which prevents duplicate processing. |
| `2026_11_20_000006_import_existing_clinic_periods_into_subscriptions` | Copies existing `clinic.start_date/end_date` into history. Safe to run again. |

Plain SQL version: `database/sql/clinic_subscription_system.sql`. It was tested on MariaDB 10.11 and also adds the rows to the `migrations` table.

---

## 4. `.env` configuration

Add the following to `.env` (the same keys have been added to `.env.example`):

```dotenv
# ---------- Email (required for OTP) ----------
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com          # or your hosting provider's SMTP host
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-app-password   # Gmail: create an "App password" (needs 2-step verification)
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-email@gmail.com   # MUST NOT be null
MAIL_FROM_NAME="${APP_NAME}"

# ---------- Razorpay ----------
RAZORPAY_KEY_ID=rzp_test_xxxxxxxxxxxx
RAZORPAY_KEY_SECRET=xxxxxxxxxxxxxxxxxxxx
RAZORPAY_WEBHOOK_SECRET=any-long-random-text

# ---------- Subscription ----------
SUBSCRIPTION_TRIAL_DAYS=14
SUBSCRIPTION_EXPIRING_SOON_DAYS=7
SUBSCRIPTION_CURRENCY=INR

# ---------- OTP ----------
OTP_CHANNEL=email
OTP_EXPIRY_MINUTES=10
OTP_MAX_ATTEMPTS=5
OTP_RESEND_COOLDOWN_SECONDS=60
```

After editing `.env`, run `php artisan config:clear`, or open `/clear-cache` (it also re-caches the config).

For local testing without real email, set `MAIL_MAILER=log`. The OTP email is then written to `storage/logs/laravel.log`.

---

## 5. Razorpay setup

1. Log in to the Razorpay Dashboard and switch to **Test Mode**.
2. Go to **Account & Settings → API Keys** and generate a key. Copy the Key ID and Secret into `RAZORPAY_KEY_ID` / `RAZORPAY_KEY_SECRET`.
3. Go to **Account & Settings → Webhooks → Add New Webhook**:
   - URL: `https://YOUR-DOMAIN/razorpay/webhook` (it must be public HTTPS; for local testing use a tunnel such as ngrok)
   - Secret: the same text as `RAZORPAY_WEBHOOK_SECRET`
   - Events: `payment.captured`, `payment.failed`, `order.paid`
4. Test payments: use the test cards / UPI IDs listed in Razorpay's documentation ("Test Card Details" / "Test UPI": `success@razorpay`, `failure@razorpay`).
5. Going live: complete Razorpay KYC, generate **Live** keys, and replace the three values in `.env`. Create the webhook again in Live mode.

**How payment security works**

| Step | Where | Protection |
|---|---|---|
| Create order | `SubscriptionController@createOrder` | The price is read from the `plans` table, never from the browser. An unpaid order for the same plan created in the last 30 minutes is reused, so repeated clicks do not create duplicate orders. |
| Checkout | Browser (`checkout.js`) | The browser only forwards Razorpay's response. |
| Verify | `SubscriptionController@verify` | 1) HMAC signature checked with the key secret. 2) The payment id must not belong to another record. 3) The payment is fetched from Razorpay server-to-server, and its order id, amount and currency must match; it must be `captured` (an `authorized` payment is captured). 4) Activation runs in a DB transaction with row locks. A payment already marked `paid` is never processed twice. |
| Failure | `SubscriptionController@failed` + webhook `payment.failed` | Recorded as failed. Nothing is activated. A paid payment is never changed to failed. |
| Webhook | `RazorpayWebhookController` | Signature checked on the raw body. Activates the plan even if the browser was closed after paying. Uses the same idempotent activation code. |

---

## 6. Complete workflow

```
NEW CLINIC
 /clinic/register ──► form (clinic, doctor, mobile, email, address, state, city, password)
        │  clinic + user saved with is_verified = 0, iStatus = 0, users.status = 0
        ▼
 6-digit OTP emailed (stored hashed, 10 min, 5 tries, 60 s resend wait)
        ▼
 /clinic/register/verify ──► correct OTP
        │  clinic verified + activated, 14-day free trial created
        ▼
 /ClinicLogin ──► dashboard (trial active)
        ▼
 Day 7 before expiry: "Expiring Soon" banner on the dashboard + sidebar badge
        ▼
 Trial / plan expired ──► every clinic page redirects to /subscription (APIs return 402)
        ▼
 /subscription ──► choose plan + billing details ──► Razorpay Checkout
        ▼
 Server verifies signature + payment ──► subscription active ──► dashboard unlocked

RENEWAL (before or after expiry)
 My Subscription ──► "Renew Plan" ──► same payment flow
   before expiry: new period starts the day after the current one ends
   after expiry:  new period starts on the payment date (or the plan's start date)

UNVERIFIED CLINIC TRIES TO LOG IN ──► a new OTP is sent and the clinic is taken to the verify page
SAME MOBILE / EMAIL REGISTERS AGAIN BEFORE VERIFYING ──► the pending registration is updated (no duplicate)
```

**Super Admin** (sidebar → *Subscription Plans*, *Clinic Subscriptions*, *Subscription Payments*):

- Add, edit, activate or deactivate plans. The total number of days is calculated automatically.
- See all clinics with their status counters and filters, plus current plan, dates and days left.
- Clinic detail page: registration details, full subscription and renewal history, and payment history (including the reason for failures).
- **Activate Subscription Manually**: pick a plan (dates are filled in automatically) or enter custom dates, the amount received and a reason.
- **Deactivate** any active period. Access ends immediately if no other period covers today.

---

## 7. Files

### New

```
app/Http/Controllers/ClinicRegistrationController.php   registration + OTP
app/Http/Controllers/SubscriptionController.php         clinic: My Subscription, order, verify, failed
app/Http/Controllers/RazorpayWebhookController.php      Razorpay webhook
app/Http/Controllers/PlanController.php                 Super Admin plans
app/Http/Controllers/ClinicSubscriptionController.php   Super Admin clinics / payments / manual activation
app/Http/Middleware/CheckClinicSubscription.php         web panel block
app/Http/Middleware/CheckClinicSubscriptionApi.php      API block (402)
app/Http/Middleware/IsSuperAdmin.php                    role_id = 1 only
app/Mail/ClinicOtpMail.php
app/Models/Plan.php, ClinicSubscription.php, ClinicPayment.php, ClinicOtpVerification.php
app/Services/SubscriptionService.php                    all subscription rules
app/Services/RazorpayService.php                        Razorpay SDK wrapper
app/Services/Otp/OtpService.php, OtpChannel.php, EmailOtpChannel.php, OtpException.php
config/subscription.php
database/migrations/2026_11_20_000001 … 000006
database/sql/clinic_subscription_system.sql
resources/views/clinic/register.blade.php, register_verify.blade.php
resources/views/emails/clinic_otp.blade.php
resources/views/subscription/index.blade.php + partials/
resources/views/plans/index.blade.php, form.blade.php
resources/views/clinic_subscriptions/index.blade.php, show.blade.php, payments.blade.php
```

### Modified (small, additive changes)

| File | Change |
|---|---|
| `app/Http/Kernel.php` | Subscription middleware added to the `web` and `api` groups; `superadmin` alias |
| `app/Http/Middleware/Authenticate.php` | `/subscription` redirects guests to the clinic login |
| `app/Http/Middleware/VerifyCsrfToken.php` | `razorpay/webhook` excluded (it is signature-protected instead) |
| `app/Http/Controllers/ClinicController.php` | `Loginstore`: unverified clinics are sent to OTP. `store`: starts the trial. `ordercreate`: validation + writes a subscription record |
| `app/Models/Clinic.php` | New fillable columns + relations |
| `app/Providers/AppServiceProvider.php` | Services registered as singletons |
| `config/services.php` | `razorpay` keys from `.env` |
| `routes/web.php` | New route groups (existing routes unchanged) |
| `resources/views/clinic/login.blade.php` | Success message + "Register here" link |
| `resources/views/common/sidebar.blade.php` | Super Admin menu items; clinic "My Subscription" item with a days-left badge |
| `resources/views/home.blade.php` | One `@include` for the expiry banner |
| `.env.example` | New keys |

### WhatsApp OTP later

1. Create `app/Services/Otp/WhatsappOtpChannel.php` implementing `OtpChannel`. Its `destination()` returns `$clinic->mobile_no` and its `send()` calls your provider.
2. Uncomment the `whatsapp` case in `OtpService::channel()`.
3. Set `OTP_CHANNEL=whatsapp`. No database change is needed.

---

## 8. Testing steps

Before testing: run the migrations, set the `.env` values from section 4, then log in as Super Admin and create at least one active plan whose end date is in the future.

**A. Plan management (Super Admin)**
1. Sidebar → Subscription Plans → Add New Plan. Enter a start date and type 90 in Duration; the end date should fill in. Save. The list should show 90 days.
2. Try price 0, or an end date before the start date. You should see validation errors.
3. Edit the plan and change the dates. Total days should update.
4. Deactivate it. It should disappear from the clinic payment page. Activate it again.

**B. Registration + OTP**
1. Log out → `/ClinicLogin` → "Register here".
2. Submit with a mobile number or email that already exists. You should get an error.
3. Submit valid details. You land on the verify page with a masked email, and the email arrives (or check `laravel.log` with `MAIL_MAILER=log`).
4. Enter a wrong OTP. You should see "Invalid OTP. 4 attempt(s) left."
5. Click Resend immediately. You should see the "Please wait … seconds" message.
6. Before verifying, try to log in with the new mobile number. You are sent back to the OTP page.
7. Enter the correct OTP. You are redirected to login with "14-day free trial is active".
8. Log in. The dashboard opens and the sidebar shows "My Subscription 14d".

**C. Subscription validation**
1. In the DB, set that clinic's trial `end_date` in `clinic_subscriptions` to yesterday (or use Super Admin → Deactivate on the trial row).
2. Refresh any clinic page (patients, appointments …). You are redirected to My Subscription with "Payment / Expired" status.
3. Log in as an employee (role 3) of that clinic. You are blocked and see "ask your clinic admin", with no payment form.
4. API: `POST /api/Patient/list` with that `clinic_id` returns HTTP 402. Another active clinic's `clinic_id` still works.
5. Super Admin and other clinics are not affected.

**D. Payment (Razorpay test mode)**
1. On My Subscription choose a plan. Check the "You will get" dates. Fill billing details → Proceed to Pay.
2. Pay with a test **failure** method. You should see "Payment failed". Payment History shows Failed with the reason, and the status shows Payment Failed.
3. Pay again with a test **success** method. You are redirected to the dashboard with "Payment successful … active until dd-mm-yyyy".
4. Check `clinic_payments`: status `paid`, `razorpay_payment_id` and `payment_method` filled. Check `clinic_subscriptions`: the row is `active` with dates.
5. Duplicate check: run the verify call again (browser dev tools → replay the request). It succeeds without creating a second subscription.
6. Webhook check: Razorpay Dashboard → Webhooks → the delivery log shows 200.

**E. Renewal**
1. With an active clinic, open My Subscription. The title reads "Renew Plan".
2. Buy a plan. The new row in history starts **the day after** the current expiry, and the Expiry Date at the top moves to the new end date.
3. With an expired clinic, buy a plan. It starts today.
4. Set a subscription to end within 7 days. The dashboard shows the yellow "expires on … Renew Plan" banner, and the status is Expiring Soon.

**F. Super Admin clinic management**
1. Clinic Subscriptions: the counters for Active / Expiring Soon / Expired / Pending Payment / Payment Failed match the list. Click a counter to filter. Search works.
2. View a clinic: registration details, history (including renewals) and payment history are shown.
3. Activate Subscription Manually: choose a plan (dates fill in), enter a reason → Activate. The clinic gets access immediately.
4. Deactivate a period. The clinic loses access if no other period covers today.
5. Subscription Payments: all transactions, the total received, and a filter by status.

**G. Existing features (regression)**
1. Super Admin → Manage Clinic: the list still shows start/end dates. Add Clinic, Edit, Change Password and Order Create all still work. Order Create now also appears in the clinic's subscription history.
2. Existing clinic logins work as before for clinics with a valid period.
3. Super Admin login (`/login`) is unchanged.

---

## 9. Verification performed

- 15 automated feature tests (282 assertions) were run on **SQLite** and on **MariaDB 10.11**. They covered legacy import, middleware (web + API), registration/OTP (expiry, attempts, resend cooldown, duplicates), plan CRUD and access control, renewal date rules, the full payment flow (forged signature, amount mismatch, retry after failure, duplicate verify, webhook-only activation), manual activate/deactivate, the existing Order Create and Add Clinic, and real Razorpay SDK signature verification.
- The migrations were run, rolled back and run again on MariaDB with sample existing clinics. The SQL file was run on a fresh copy.
- The screens were rendered in Chrome with the existing theme.
- Not tested here: a live Razorpay Checkout (it needs your API keys) and real SMTP delivery. Use sections D and B above for those.
