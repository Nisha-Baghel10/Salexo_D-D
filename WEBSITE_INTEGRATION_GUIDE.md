# Salexo Website ↔ Dental Clinic Management System: Integration Guide

This guide covers the integration of the **salexo-dentist** website with **dental_clinic_new** (Laravel 9.52, PHP 8, MySQL).
It builds on the existing subscription system described in `IMPLEMENTATION_GUIDE.md`. That system covers plans, email-OTP registration, trial, `clinic_subscriptions`, `clinic_payments`, Razorpay and the expiry lock, and none of it was rebuilt.

---

## 1. What already existed and how it was reused

| Existing | Used for |
|---|---|
| `ClinicController@Loginstore` (mobile + password, `users` table, one `web` guard) | Website login form posts here. **No new login system.** |
| `ClinicRegistrationController` + `OtpService` (email OTP) | Website "Days Free Trial" / registration. Extended with plan choice and T&C acceptance. |
| `plans` table + `PlanController` | Website plans (5 display columns added), plus delete. |
| `clinic_subscriptions`, `SubscriptionService` (trial, renewals, date rules) | Free trial / paid plan linked to the clinic. Trial length now comes from Settings. |
| `CheckClinicSubscription` middleware | Trial/plan expiry → redirect to the payment page (unchanged; website pages allowed). |
| `clinic_payments` + `SubscriptionController` + Razorpay webhook | Razorpay orders/verification, extended with GST, internal order reference and invoices. |
| `razorpay/razorpay`, `barryvdh/laravel-dompdf`, `maatwebsite/excel`, `ezyang/htmlpurifier` (already in `vendor`) | Payments, invoice PDF, Excel export, HTML sanitizing. **No new Composer package.** |

Your **Super Admin login (`/login`) and the existing clinic login page (`/ClinicLogin`) are unchanged.** The only URL whose behaviour changed is `/`: it used to redirect to `/login` and now shows the website home page.

---

## 2. Installation

1. **Back up** the database and the project folder.
2. Copy the project files over your current project (or deploy the integrated project as-is). `vendor/` is unchanged, so no `composer install` is needed.
3. Database: run **one** of these:
   ```bash
   php artisan migrate            # recommended
   ```
   or import `database/sql/website_integration.sql`. It was tested on a fresh copy of your dump and produces exactly the same schema. It also registers the migrations, so `migrate` will not run them again.
4. Writable folders: `storage/` and `public/upload/` (blog and testimonial images go to `public/upload/blogs` and `public/upload/testimonials`).
5. `.env`: **no new keys are required.** All new settings live in the database (Super Admin → Settings). Please check these existing ones:
   - `MAIL_*`: needed for OTP, demo-request, registration and invoice emails. `MAIL_PASSWORD` is not set in the current `.env`.
   - `RAZORPAY_KEY`, `RAZORPAY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`: `config/services.php` reads these names.
   - `APP_URL`: your domain (used in email links).
6. `php artisan optimize:clear` (or open `/clear-cache`).
7. Log in as Super Admin → **Settings**, then fill in the company legal name, GSTIN, address, state, SAC code and invoice prefix. Check the GST rates and trial days.

---

## 3. URLs

| Website (public) | |
|---|---|
| `/` | Home: testimonials and latest blogs from the database |
| `/plans` | Free trial + active plans marked "show on website" |
| `/blog`, `/blog/{slug}` | Published blogs (server-rendered, meta title/description, JSON-LD) |
| `/terms-and-conditions`, `/privacy-policy` | Published version only |
| `/sign-in` | Website login → existing `Loginstore` |
| `/clinic/register` (`?plan=trial` or `?plan={id}`) | Existing registration, now in the website design |
| `/clinic/register/verify` | Email OTP step |
| `/index.html`, `/plans.html`, `/blog-detail.html?post=…` … | 301 redirects to the new URLs |

| Super Admin (sidebar) | |
|---|---|
| Subscription Plans | + tagline, features, "Best value", show on website, sort order, delete |
| Payment Management | All payments, filters, GST break-up, invoice, Excel export |
| Request a Demo | Requests, status workflow, form fields |
| Website Content → Testimonials / Blogs / Terms & Conditions / Privacy Policy / Terms Acceptances | |
| Settings | Company & invoice, GST, invoice numbering, subscription & trial, demo |

The clinic panel keeps **My Subscription**, which now has a GST preview, a state drop-down and invoice view/download.

---

## 4. How it works

### 4.1 Clinic registration (website)
1. "Days Free Trial", "Start free trial", the trial e-mail boxes and every "Choose plan" button open `/clinic/register`, with `?plan=` preselecting a plan.
2. The form collects clinic, doctor, mobile, email, address, state, city and password. It also asks for **a plan (Free Trial or any active paid plan)** and a **mandatory T&C checkbox**.
3. On submit (existing `ClinicRegistrationController@store`):
   - The clinic and user are saved unverified (existing logic). The chosen plan goes into `clinic.registration_plan_type/registration_plan_id`.
   - A **`clinic_terms_acceptances`** row is stored with the T&C version, date/time, IP, browser, **full text snapshot and its SHA-256 hash**. `clinic.terms_accepted_at` and `terms_version` are also set.
   - The email OTP is sent (existing `OtpService`).
4. After the OTP is verified:
   - **Free Trial:** a trial subscription is created for *trial days* from Settings: start = today, end = today + N (existing rule), and `clinic.start_date/end_date` are synced.
   - **Paid plan:** no trial. After login, the expiry middleware sends the clinic to *My Subscription* with that plan selected. A clinic that never had any period can still choose "Start free trial" once.
   - A **registration confirmation email** is sent. It contains the account details, plan/trial dates and the accepted T&C (version, timestamp, full text), with a **PDF copy attached**.
5. The clinic logs in at `/sign-in` with the existing login and lands on its existing dashboard.

### 4.2 Free-trial expiry
This uses the existing `CheckClinicSubscription` middleware. When no subscription covers today, every clinic page redirects to **My Subscription**, which lists the purchasable paid plans with the exact dates the clinic will get. Employees see the status but cannot pay. Website pages stay reachable.

### 4.3 Razorpay payment
1. `POST /subscription/order`: the price comes from `plans`. **GST is calculated on the server** (see 4.6), and an internal reference **`SALEXO-DENT-{n}`** is generated from a locked counter. The Razorpay order is created for the **GST-inclusive amount**, with our reference as `receipt` and in `notes`. The real Razorpay order id is stored separately in `razorpay_order_id`.
2. Razorpay Checkout runs in the browser.
3. `POST /subscription/verify` (existing checks):
   - HMAC signature check
   - the payment id must not already be used
   - a server-to-server fetch whose order id, **amount (incl. GST)** and currency must match
   - capture if needed

   Activation then runs in a DB transaction with row locks; it is retried up to 3× on a deadlock and is idempotent. The transaction stores the gateway response, activates the subscription and **creates the invoice**. The invoice PDF is emailed after commit.
4. Failures (browser report or `payment.failed` webhook) are recorded and never activate anything or create an invoice.
5. Duplicate protection: the order is reused for repeat clicks (same plan + same final amount within 30 min), and there are unique keys on `razorpay_order_id`, `razorpay_payment_id`, `order_reference` and `clinic_invoices.clinic_payment_id`. An already-paid payment is never processed again, by either the browser or the webhook.

### 4.4 Invoice numbering (`App-Dent-2627-01`)
- Number = `{invoice_prefix}-{sequence padded to N digits}`. The prefix, starting number and digits are set in Settings → Invoice Numbering.
- `document_sequences` holds **one counter per prefix**. When the prefix changes (e.g. to `App-Dent-2728`), the new series starts at 01 and the old counter is kept. Switching back to an old prefix continues that series, so a number is never reused.
- Invoices already issued are never changed. Company and customer details are stored on the invoice as a snapshot.
- The number is taken **only inside the payment-activation transaction**, after verification. The counter row is locked (`SELECT … FOR UPDATE`) until commit, so simultaneous payments queue up and a rolled-back payment does not use a number. The counter row is created in its own statement before the transaction, which avoids a deadlock found during testing (see §7). Unique keys on `invoice_number` and (`invoice_prefix`, `sequence_number`) are the final guard.
- A higher "starting number" moves a series forward; it can never move it backwards.
- Payments made before this release (e.g. `SALEXO-DENT-1`) have no invoice. Super Admin can click **Generate invoice** on the payment detail page.

### 4.5 Request a Demo (email OTP)
1. The floating button and popup are on **every website page** (layout). Any element with `data-demo-open` also opens it.
2. The fields come from **Super Admin → Request a Demo → Form Fields**:
   - Name, Email and Mobile are always shown and required.
   - Clinic name and Message can be hidden, made optional or made required.
   - Custom fields (text, email, phone, number, long text, drop-down) can be added; their values are stored in `demo_requests.extra_fields`.
   - Validation runs both in the browser and on the server.
3. "Get OTP & Verify" stores the request as **unverified** and emails a 6-digit code. Only the hash is stored. The code is valid for 10 minutes.
4. Sending limits:
   - one resend per 60 s
   - at most 5 codes per request
   - at most 5 codes per email address per hour
   - route throttling per IP
5. Verifying limits: 5 wrong attempts per code.
6. A correct OTP marks the request **verified + submitted** (`email_verified_at`, `submitted_at`). It then emails a confirmation to the visitor and a notification to the Settings → Demo email (or the company email).
7. The admin list shows verified requests by default (unverified ones are under a filter). It shows date/time and verification status and has filters. The detail page lets the admin set the status (Pending, Contacted, Demo Scheduled with date/time, Completed, Rejected) with remarks and records who changed it and when.

### 4.6 GST
- Settings → GST: on/off, SGST %, CGST %, IGST %, and the rule.
- **Rule "auto" (default):** the place of supply is the state code in the customer's GSTIN, or otherwise the billing state, which is now a required drop-down on the payment page.
  - Same state as the company (Settings → Company → State) → **CGST + SGST**.
  - Different state → **IGST**.
- Rule "intra" always uses CGST + SGST.
- GST is **added to** the plan price: ₹10,000 + 9% SGST ₹900 + 9% CGST ₹900 = **₹11,800**. The website plans page now says "exclusive of GST" (it previously said "inclusive").
- All money is calculated in integer paise and percentages in basis points, rounded half-up per tax line, with no floating-point maths. It is stored in `DECIMAL(10,2)` columns, with SGST/CGST/IGST % and amounts in separate columns.
- Rates exist in one place (Settings). Payments and invoices keep the rates that applied at the time.

### 4.7 Content management
- **Plans:**
  - add, edit, activate/deactivate and delete (soft delete, so existing subscriptions and invoices stay intact)
  - website fields: tagline, features (one per line), "Best value", show on website, sort order
- **Testimonials:** name, designation, tag, description, photo, rating 1–5, sort order, active/inactive, delete. The home page orbit, quote card, marquee and average rating use them.
- **Blogs:**
  - fields: title, slug (auto, unique), category, featured image, short description, rich-text content, author, tags, read time, meta title and meta description
  - draft/publish/unpublish, scheduled publish date, delete
  - the HTML is sanitized with HTMLPurifier
- **Terms & Conditions / Privacy Policy:**
  - Every change is a numbered version (draft → publish). Exactly one version is published; it is shown on the site and accepted at registration.
  - A version that clinics have accepted is locked; create a new version instead.
  - *Terms Acceptances* shows exactly what each clinic accepted, with an integrity check of the stored hash.
  - Nothing is hard-coded on the website. When no version is published, the page says it is being updated.

---

## 5. Database changes

New tables:

| Table | Purpose |
|---|---|
| `settings` | Key/value Super Admin settings (company, GST, invoice prefix/start/digits, order prefix, trial days, demo) |
| `document_sequences` | Counters per (type, prefix): invoice numbers and `SALEXO-DENT` order references |
| `testimonials` | Website testimonials |
| `blogs` | Website blog |
| `legal_documents` | Versioned Terms & Conditions / Privacy Policy |
| `clinic_terms_acceptances` | Accepted T&C version, timestamp, IP, browser, full text snapshot + SHA-256 (FK → `clinic`, `legal_documents`) |
| `demo_form_fields` | Request-a-demo form fields |
| `demo_requests` | Demo requests, OTP state, verification, status workflow |
| `clinic_invoices` | Tax invoices (FK → `clinic_payments`, unique per payment; snapshot of company and customer) |

Modified tables (columns added only; nothing removed or renamed):

| Table | Added |
|---|---|
| `plans` | `tagline`, `features`, `is_featured`, `show_on_website`, `sort_order` |
| `clinic` | `registration_plan_type`, `registration_plan_id`, `terms_accepted_at`, `terms_version` |
| `clinic_payments` | `order_reference` (unique), `plan_name`, `tax_type`, `place_of_supply`, `sgst_percent`, `sgst_amount`, `cgst_percent`, `cgst_amount`, `igst_percent`, `igst_amount`, `total_gst`, `total_amount`, `gateway_response`. Existing rows are back-filled (`total_amount = amount`, `SALEXO-DENT-1…`). |

`clinic_invoices.clinic_id` has no foreign key on purpose. Invoices are tax records and must survive the existing hard **Delete Clinic** action.

Data migration `2026_11_27_000011_seed_website_content` copies the website's existing content into the new tables: T&C and Privacy v1.0, 8 testimonials, 9 blog posts and the 5 demo-form fields. Each table is only filled when it is empty.

SQL: `database/sql/website_integration.sql`.

---

## 6. Files

### Modified (small, additive changes)
| File | Change |
|---|---|
| `routes/web.php` | `/` → website; public website and demo routes; old `.html` redirects; Super Admin routes (content, demo, payments, settings, plan delete); clinic tax preview, start trial and invoice routes. Existing routes are unchanged. |
| `app/Http/Controllers/ClinicRegistrationController.php` | Website views; plan choice; T&C snapshot; paid-plan path (no trial); confirmation email |
| `app/Http/Controllers/SubscriptionController.php` | GST calculation, `SALEXO-DENT-{n}` reference, GST-inclusive Razorpay amount, gateway response, tax preview, start trial, preselected plan |
| `app/Http/Controllers/PlanController.php` | Website fields, delete |
| `app/Services/SubscriptionService.php` | Trial / "expiring soon" days from Settings; invoice creation inside activation (+ email after commit, deadlock retry); `canStartTrial()` |
| `app/Http/Middleware/CheckClinicSubscription.php` | Website pages allowed for expired clinics |
| `app/Models/Plan.php`, `Clinic.php`, `ClinicPayment.php`, `ClinicSubscription.php` | New fillable/casts/relations; payable amount used for Razorpay |
| `app/Providers/AppServiceProvider.php` | `SettingsService` singleton, website view composer |
| `resources/views/common/sidebar.blade.php` | Super Admin menu: Payment Management, Request a Demo, Website Content, Settings |
| `resources/views/plans/form.blade.php`, `plans/index.blade.php` | Website fields, delete button |
| `resources/views/subscription/index.blade.php` | State drop-down, GST preview, start-trial card, invoice links |

`ClinicController` (login) is **not** modified. The old `resources/views/clinic/register*.blade.php` files are kept but no longer used.

### New
```
app/Http/Controllers/Website/WebsiteController.php        website pages
app/Http/Controllers/Website/DemoRequestController.php    demo popup: send / verify OTP
app/Http/Controllers/Admin/{Testimonial,Blog,LegalDocument,DemoRequest,DemoFormField,PaymentManagement,Settings}Controller.php
app/Http/Controllers/InvoiceController.php                invoice view / PDF / email (admin + own clinic)
app/Http/Controllers/Concerns/HandlesImageUploads.php
app/Http/View/Composers/WebsiteComposer.php
app/Services/{SettingsService,GstCalculator,Money,IndianStates,SequenceService,InvoiceService,InvoiceMailer,AmountInWords,LegalContent}.php
app/Models/{Setting,DocumentSequence,Testimonial,Blog,LegalDocument,ClinicTermsAcceptance,DemoFormField,DemoRequest,ClinicInvoice}.php
app/Mail/{ClinicRegistrationConfirmationMail,DemoRequestMail,ClinicInvoiceMail}.php
app/Exports/ClinicPaymentsExport.php
database/migrations/2026_11_27_000001 … 000011
database/seeders/data/website_content.json
database/sql/website_integration.sql
resources/views/website/**            layout, header, footer, home, plans, blog, legal, login, register, verify
resources/views/admin/**              testimonials, blogs, legal, demo_requests, payments, settings
resources/views/invoices/**           show (print), pdf, shared body
resources/views/emails/{registration_confirmation,demo_request,clinic_invoice}.blade.php
resources/views/pdf/accepted_terms.blade.php
public/website/{css,js,assets}        website files (style.css unchanged; integration.css added; main.js / demo-request.js connected to Laravel; blog-data.js removed, posts come from the DB)
tests/Feature/Integration/*           36 automated tests
.env.testing.example
```

---

## 7. Testing

### Automated (36 tests, 425 assertions, all passing)
The tests run against a **copy of your real data** (SQL dump + migrations), and every test is rolled back. Razorpay is replaced by a local fake with the same signature algorithm.
```bash
cp .env.testing.example .env.testing        # set DB user/password
mysql -e "CREATE DATABASE dental_clinic_test"
mysql dental_clinic_test < dental_clinic_new.sql
php artisan migrate --env=testing
php vendor/bin/phpunit
```
They cover:
- Website pages and dynamic content.
- Draft/unpublished hiding and HTML sanitizing.
- Trial days from Settings, the old `.html` redirects, and existing logins unchanged.
- The full free-trial registration with T&C snapshot and email + PDF.
- Paid-plan registration through to the payment page.
- Demo OTP: wrong code, attempt limit, cooldown, per-email cap, custom fields and admin status.
- GST examples, including rounding, IGST, GSTIN override and disabled GST.
- The full Razorpay flow: order reuse, forged signature, `SALEXO-DENT-{n}`, invoice `App-Dent-2627-01`, duplicate verify, invoice PDF.
- Prefix change → new series from 01 / old untouched / higher start.
- Webhook-only activation and replay.
- Admin access control, CRUD for all modules, the Payment Management filters and a real `.xlsx` export.
- Regression of the existing dashboards and clinic pages.

**Concurrency:** 25 parallel PHP processes × 10 numbers against MariaDB gave 250 unique, gap-free numbers in every round, both standalone and nested inside a payment-style transaction. The first version of the counter produced 2 duplicates under this test (a deadlock when two first payments create the row for a new prefix at the same time). This was fixed before delivery.

Bugs found by testing and fixed:
- **"Remember me" on the website login was removed.** The `users` table has no `remember_token` column, so it would have crashed the login.
- A crash on Settings save when GSTIN/PAN were left empty.

### Manual checklist (staging)
1. Super Admin → Settings: enter the company details and GSTIN. Check that the "next invoice number" preview shows `App-Dent-2627-01`.
2. Super Admin → Subscription Plans: give a plan features and "show on website". Check `/plans`.
3. `/`: testimonials and blogs come from the panel. Deactivate a testimonial or unpublish a blog and refresh.
4. Request a Demo on any page: the email OTP arrives; a wrong code shows an error; the right code shows the thank-you screen. Check the request in Super Admin → Request a Demo and set "Demo Scheduled".
5. `/clinic/register`: register with Free Trial, verify the OTP, check the confirmation email (T&C version + PDF), then log in at `/sign-in` and land on the dashboard.
6. Register again choosing a paid plan, verify, log in: you land on My Subscription with that plan selected.
7. Expire a trial (set its `end_date` to yesterday). Clinic pages now redirect to My Subscription.
8. Razorpay **test mode**: choose Gujarat and check ₹X + SGST + CGST; choose another state and check IGST. Pay with `success@razorpay`. The invoice is emailed, and the payment and invoice show in Payment Management. Export Excel with filters.
9. Change the invoice prefix to `App-Dent-2728` and pay again. The new invoice is `App-Dent-2728-01`, and old invoices are unchanged.
10. T&C: create v1.1, publish it, register a new clinic, check Terms Acceptances, and confirm v1.1 is now locked.

### Not tested here
A live Razorpay Checkout (needs your keys and internet), real SMTP delivery, MySQL 8 itself (the tests used MariaDB 10.11 with your dump; the SQL uses no MariaDB-only features), and the CDN-loaded rich-text editor (CKEditor). If the CDN is blocked, the editor falls back to a plain HTML textarea.

---

## 8. Notes and pre-existing issues (unchanged)
- The website still needs the internet for its CDNs (Bootstrap, Three.js, Google Fonts), as before.
- Placeholder marketing text on the website (e.g. "1,200+ clinics", stats) is unchanged.
- **Have your tax advisor confirm** the SAC code, the GST treatment and the invoice format, and have the Terms/Privacy text (template content copied from the old site) reviewed by your legal advisor.
- Pre-existing: `routes/api.php` refers to the missing `PatientTreatmentApiController`, so `php artisan route:list` fails. The existing closure routes also prevent `route:cache`.
- `.env` contains live-looking Razorpay test keys and an `APP_KEY`. Keep the file out of version control.
