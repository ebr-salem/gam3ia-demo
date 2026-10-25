# Build Guide — Main Sharia Society (Egypt) System — Step-by-Step for a Code Agent

> **Goal:** A web application to manage beneficiary data (Orphan Sponsorship + Support for Poor Families and the Elderly) and to issue monthly disbursement sheets and seasonal aid sheets.
> **Stack:** Frontend: React (latest stable) — Backend: Laravel API (latest stable).
> **Language note:** The application UI and all printed reports are in **Arabic (RTL)**. Code identifiers are in English. Arabic labels are shown in parentheses where they must appear in the UI or reports.

---

## 0. General Rules for the Agent (read first)

1. **Do not hard-code version numbers.** Use the latest stable release at execution time and verify it:
   - `composer create-project laravel/laravel backend` (pulls the latest), then `php artisan --version` and check the required PHP version in the official Laravel docs.
   - `npm view react version` and `npm create vite@latest`.
   - Record the versions actually installed in `README.md`.
2. **Execute the steps in order.** After each phase run the tests (`php artisan test` and `npm run build`) and do not move on until they pass.
3. **All user-facing text is Arabic** and the **layout is RTL** everywhere. Code names (tables, columns, variables) are English.
4. **Security:** The data is sensitive (national IDs, phone numbers, orphan data). Never log national IDs, use Form Requests for validation, Policies for authorization, and HTTPS in production.
5. **Money:** `decimal(10,2)` in the database, returned from the API as strings (to avoid float issues).
6. **Business decisions are already confirmed** (see Section 16). Implement them as written.
7. Commit after each major step with a clear message.

---

## 1. System Overview

### 1.1 Programs (departments)
| Value (enum) | Arabic name |
|---|---|
| `orphan_sponsorship` | كفالة الأيتام (Orphan Sponsorship) |
| `family_aid` | مساعدة الأسر الفقيرة وكبار السن (Aid for Poor Families and the Elderly) |

Each registered family (mother/guardian) belongs to exactly one program (`program`).

### 1.2 Main features
1. **Data entry:** mother/family data + children data + father's death certificate.
2. **Monthly disbursement sheet:** sponsorship and aid amount per eligible family, with the amount written in words (tafqeet), disbursement date (end of month, automatic), and a signature column. **One sheet per program per month.**
3. **Seasonal aid sheet (in-kind or cash):** for all cases or for manually selected cases, with the aid type and date as the report title.
4. **Printing** of sheets as A4 Arabic RTL documents.

---

## 2. Business Rules

### 2.1 Eligibility
- A family appears in any sheet **only if** `status = eligible`.
- A child counts toward "number of children" and toward the sponsorship amount **only if** `status = eligible`.
- **A child's status is changed manually, and a reason is mandatory** when setting a child to `ineligible` (e.g., reached age limit, married, stopped education, deceased, etc.). There is no automatic age cut-off. Store the reason and the date of change.

### 2.2 Monthly disbursement amount
```
Amount = (number of eligible children × monthly sponsorship amount per child)
       + monthly aid amount by family condition (A / B / C)
```
- Values are stored in the `settings` table and edited from a "Disbursement Settings" screen (never hard-coded):
  - `child_sponsorship_amount` — monthly sponsorship per child (**a single flat value**; it does not vary by education stage or age).
  - `family_aid_amount_a` / `_b` / `_c` — monthly aid for critical / medium / normal condition.
- The pension value is **stored for display and review only** and is not part of the calculation.
- The user may manually edit the amount of any line inside a `draft` sheet only; the tafqeet is regenerated automatically.

### 2.3 Guardian
- If `is_guardian = true`, the guardian is the mother and her name appears in the sheets.
- If `is_guardian = false`, `guardian_name` is required, and `guardian_national_id` and `guardian_phone` are optional; the guardian's name appears in the sheets instead of the mother's.
- The model accessor `guardian_display_name` returns the correct name.

### 2.4 Disbursement date
- Default: **the last day of the sheet's month**, computed by the backend (`Carbon::create($year,$month)->endOfMonth()`), displayed by the frontend (editable before finalizing).

### 2.5 Historical snapshot
- When a sheet is created, values (guardian name, children count, amount, amount in words) are copied into the items table so that old sheets do not change if family data changes later.

### 2.6 Elderly beneficiaries
- Elderly beneficiaries are registered as families in the `family_aid` program, using the same fields (the name goes in the "mother/beneficiary name" field), typically with no children. **No extra fields are needed.**

---

## 3. Phase 1 — Backend Setup (Laravel)

```bash
composer create-project laravel/laravel backend
cd backend
php artisan install:api          # installs Sanctum and prepares routes/api.php
```

1. **Database:** MySQL 8+ (or MariaDB) with `utf8mb4` and `utf8mb4_unicode_ci`. Configure `.env`. SQLite is acceptable for local development.
2. **Locale and timezone** in `.env` and `config/app.php`:
   - `APP_LOCALE=ar`, `APP_FALLBACK_LOCALE=en`, timezone `Africa/Cairo`.
   - Create Arabic validation messages (`lang/ar/validation.php`) — e.g. via `php artisan lang:publish` then translate.
3. **CORS & Sanctum (SPA cookie mode):**
   - Configure `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, and `config/cors.php` (`supports_credentials = true`).
   - In development: React runs on `localhost:5173` and uses a **Vite proxy** for `/api` and `/sanctum` to Laravel to avoid cross-origin issues.
4. **Suggested folder structure:**
   ```
   app/
     Enums/            (Program, FamilyCondition, EligibilityStatus, Gender, EducationStage, AidType, SheetStatus, UserRole)
     Models/
     Http/Controllers/Api/
     Http/Requests/
     Http/Resources/
     Rules/            (EgyptianNationalId, EgyptianPhone)
     Services/         (ArabicNumberToWords, DisbursementCalculator, DisbursementSheetService, AidDistributionService)
     Policies/
   tests/Feature, tests/Unit
   ```

---

## 4. Phase 2 — Database (Migrations)

> Use PHP backed enums stored with `->string()` plus a model cast (easier to maintain than MySQL `enum`).

### 4.1 `users`
Add: `role` (`admin` | `operator`) — default `operator`, and `is_active` boolean.

### 4.2 `families` (mother/family data)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| program | string | `orphan_sponsorship` / `family_aid` |
| mother_name | string | required |
| national_id | string(14) | **unique**, required |
| pension_amount | decimal(10,2) | default 0 (pension in EGP, display only) |
| family_condition | string(1) | `A` critical / `B` medium / `C` normal |
| phone | string(20) | |
| is_guardian | boolean | default true |
| guardian_name | string null | required if is_guardian=false |
| guardian_national_id | string(14) null | |
| guardian_phone | string(20) null | |
| status | string | `eligible` / `ineligible` |
| address | text null | optional |
| notes | text null | |
| timestamps + softDeletes | | |

Indexes: `national_id` (unique), `program`, `status`, `mother_name`.

### 4.3 `death_certificates` (father's death certificate)
| Column | Type |
|---|---|
| id | PK |
| family_id | FK → families (cascade) |
| father_name | string |
| death_date | date |
| certificate_number | string |
| timestamps | |

> Kept separate from children because one father's certificate applies to several children, and a family may have more than one father (second marriage). Unique on `certificate_number`.

### 4.4 `children`
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| family_id | FK → families (cascade) | |
| death_certificate_id | FK null → death_certificates (nullOnDelete) | |
| name | string | required |
| national_id | string(14) | **required and unique** |
| gender | string | `male` / `female` |
| education_stage | string | `nursery`, `primary`, `preparatory`, `secondary`, `university`, `not_enrolled`, `other` |
| status | string | `eligible` / `ineligible` |
| status_reason | text null | **required when status = ineligible** |
| status_changed_at | timestamp null | set whenever status changes |
| status_changed_by | FK null → users | |
| birth_date | date | derived from the national ID |
| timestamps + softDeletes | | |

### 4.5 `settings`
`key` (unique string), `value` (string). Defaults are seeded: `child_sponsorship_amount`, `family_aid_amount_a`, `family_aid_amount_b`, `family_aid_amount_c` (start with zeros or placeholders and clearly flag in the UI that they need to be configured).

### 4.6 `disbursement_sheets` (monthly disbursement sheet)
`id`, `program` (**required** — one sheet per program), `month` (tinyint), `year` (smallint), `disbursement_date` (date), `status` (`draft` / `finalized`), `created_by` FK, `finalized_at` null, `notes` null, timestamps.
Unique on (`program`, `month`, `year`).

### 4.7 `disbursement_sheet_items`
`id`, `sheet_id` FK (cascade), `family_id` FK, `serial`, `guardian_name` (snapshot), `children_count`, `amount` decimal(10,2), `amount_in_words` string, timestamps.
Unique on (`sheet_id`, `family_id`).

### 4.8 `aid_distributions` (seasonal aid sheet)
`id`, `title` (e.g., Ramadan aid / Udhiyah meat), `aid_type` (`in_kind` / `cash`), `item_name` null (item name for in-kind, e.g., "food box"), `unit` null (box, kg…), `distribution_date` date, `default_quantity` decimal(10,2), `status` (`draft` / `finalized`), `created_by`, `notes`, timestamps.

### 4.9 `aid_distribution_items`
`id`, `distribution_id` FK (cascade), `family_id` FK, `serial`, `guardian_name` (snapshot), `quantity` decimal(10,2), timestamps. Unique on (`distribution_id`, `family_id`).

---

## 5. Phase 3 — Models, Enums, and Rules

1. Create the enums (each with a `label()` method returning the Arabic text, used by the Resources).
2. Models with relationships:
   - `Family`: `hasMany(Child)`, `hasMany(DeathCertificate)`, accessors: `guardian_display_name`, `eligible_children_count`.
   - `Child`: `belongsTo(Family)`, `belongsTo(DeathCertificate)`.
   - Other models per the tables above. Enable `casts` for enums and amounts.
3. **`Rules/EgyptianNationalId`** (14 digits):
   - First digit `2` (before 2000) or `3` (2000 onward).
   - Digits 2–7: `YYMMDD`, an actually valid birth date.
   - Digits 8–9: valid governorate code (`01–04`, `11–19`, `21–29`, `31–35`, `88` for those born abroad).
   - Digit 13: odd = male, even = female.
   - Create a `NationalIdParser` helper returning `birth_date` and `gender`. Used to auto-fill gender and birth date (via an endpoint or mirrored logic in the frontend). **The backend must also verify that the submitted `gender` and `birth_date` match the national ID.**
4. **`Rules/EgyptianPhone`:** mobile `01[0125]\d{8}` or an acceptable landline format (8–10 digits including area code).
5. **Input normalization:** in every Form Request's `prepareForValidation()`, convert Arabic-Indic digits (`٠١٢٣٤٥٦٧٨٩`) to Latin digits and strip spaces from national IDs and phone numbers.
6. **Child status validation:** `status_reason` is required when `status = ineligible`; set `status_changed_at` and `status_changed_by` automatically on status change.

---

## 6. Phase 4 — Authentication and Authorization

- Sanctum SPA: `POST /api/login`, `POST /api/logout`, `GET /api/user` (with `GET /sanctum/csrf-cookie` before login).
- Throttle the login endpoint.
- Roles:
  - `admin`: everything + settings + user management + finalizing sheets.
  - `operator`: enter and edit data and create draft sheets; no permanent deletion, no settings, no finalizing.
- Implement via Policies/Gates and test the permissions.
- Seeder: an initial admin user (credentials from `.env`; **change the password immediately in production**).

---

## 7. Phase 5 — API Endpoints

All routes are under `/api`, behind `auth:sanctum`, responses use API Resources, and lists use `paginate()`.

| Method | Path | Description |
|---|---|---|
| GET | `/families` | List + search (name / national ID / phone) + filters (`program`, `status`, `family_condition`) + sorting |
| POST | `/families` | Create a family (accepts nested `children` and `death_certificates` arrays in a single Transaction) |
| GET | `/families/{id}` | Details with children and death certificates |
| PUT | `/families/{id}` | Update |
| DELETE | `/families/{id}` | Soft delete (admin only) |
| POST | `/families/{id}/children` | Add a child |
| PUT | `/children/{id}` | Update a child (changing status to ineligible requires `status_reason`) |
| DELETE | `/children/{id}` | Delete a child |
| POST | `/families/{id}/death-certificates` | Add a death certificate |
| PUT/DELETE | `/death-certificates/{id}` | Update / delete |
| GET | `/dashboard/stats` | Totals (eligible families, eligible children, per program, latest sheets) |
| GET/PUT | `/settings` | Read/update disbursement values (admin) |
| GET | `/disbursement-sheets` | List sheets |
| POST | `/disbursement-sheets` | Create a sheet (`program`, `month`, `year`) → auto-generates items as draft |
| GET | `/disbursement-sheets/{id}` | Sheet with items |
| PATCH | `/disbursement-sheets/{id}/items/{item}` | Edit an item's amount (draft only) |
| DELETE | `/disbursement-sheets/{id}/items/{item}` | Exclude a family from the sheet (draft only) |
| POST | `/disbursement-sheets/{id}/finalize` | Finalize (admin) — read-only afterwards |
| DELETE | `/disbursement-sheets/{id}` | Delete (draft only) |
| GET | `/aid-distributions` | List |
| POST | `/aid-distributions` | Create with `family_ids[]` (manual selection) **or** `select_all_eligible=true` (+ optional `program` filter) |
| GET | `/aid-distributions/{id}` | Details and items |
| PATCH | `/aid-distributions/{id}/items/{item}` | Edit quantity |
| POST/DELETE | `/aid-distributions/{id}/items` / `.../items/{item}` | Add / remove a family (draft only) |
| POST | `/aid-distributions/{id}/finalize` | Finalize |
| GET | `/lookup/national-id/{id}` | Returns the derived `birth_date` and `gender` (optional) |

---

## 8. Phase 6 — Services

### 8.1 `ArabicNumberToWords` (tafqeet)
- A standalone class with no DB dependency, with **complete unit tests**. Do not rely on an unmaintained package; write it in-house.
- Supports numbers up to at least millions, and fractions (piasters).
- Final format: `فقط {amount} جنيهاً مصرياً لا غير` ("Only {amount} Egyptian pounds, no more"), handling singular, dual, and plural correctly.
- **Mandatory test cases (contract):**

| Amount | Expected output |
|---|---|
| 1 | فقط جنيه مصري واحد لا غير |
| 2 | فقط جنيهان مصريان لا غير |
| 5 | فقط خمسة جنيهات مصرية لا غير |
| 11 | فقط أحد عشر جنيهاً مصرياً لا غير |
| 100 | فقط مائة جنيه مصري لا غير |
| 1250 | فقط ألف ومائتان وخمسون جنيهاً مصرياً لا غير |
| 3000 | فقط ثلاثة آلاف جنيه مصري لا غير |
| 350.50 | فقط ثلاثمائة وخمسون جنيهاً مصرياً وخمسون قرشاً لا غير |

### 8.2 `DisbursementCalculator`
- Input: `Family` → Output: `['children_count' => int, 'amount' => string]` per Section 2.2.
- Reads values from `settings` (short-lived cache, cleared on update).

### 8.3 `DisbursementSheetService::generate(program, month, year)`
1. Transaction.
2. Prevent duplicates for the same (program, month, year) with a clear Arabic message.
3. Fetch families with `status=eligible` and the given `program`, ordered by name.
4. For each family, compute the amount and tafqeet and store the snapshot.
5. Skip families whose amount is 0 (and return a warning with their count).
6. `disbursement_date` = last day of the month, automatically.

### 8.4 `AidDistributionService::create(...)`
- Supports manual selection (`family_ids`) or all eligible families, setting `quantity = default_quantity` for each item with the option to edit individual quantities later.
- Accepts only `eligible` families (unless the user explicitly sends `allow_ineligible=true`; default: not allowed).

---

## 9. Phase 7 — Backend Tests

Write tests (Pest or PHPUnit, whichever is the default in the current version):
- Unit: `EgyptianNationalId`, `ArabicNumberToWords`, `DisbursementCalculator`.
- Feature: CRUD for families and children; unique national ID checks for both families and children; required child national ID; gender/birth date consistency with the national ID; Arabic-digit normalization; `status_reason` required for ineligible children; creating a disbursement sheet (excludes ineligible, counts only eligible children, end-of-month date); duplicate prevention per program/month/year; no edits after finalizing; permissions (operator vs admin); creating an aid sheet with manual selection and with all.
- Run `php artisan test` and make sure everything is green before moving to the frontend.

---

## 10. Phase 8 — Frontend Setup (React)

```bash
npm create vite@latest frontend -- --template react-ts
cd frontend
npm install react-router-dom @tanstack/react-query axios react-hook-form zod @hookform/resolvers
npm install -D tailwindcss @tailwindcss/vite     # follow the current Tailwind docs
npm install @fontsource/cairo                    # local Arabic font (no CDN)
```

1. **RTL:** in `index.html`: `<html lang="ar" dir="rtl">`. Use Tailwind logical utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `text-start`) instead of `ml/mr/pl/pr`.
2. **Font:** import `@fontsource/cairo` and make it the base font.
3. **Vite proxy** in `vite.config.ts`: `/api` and `/sanctum` → `http://localhost:8000`.
4. **Axios instance:** `withCredentials: true`, `withXSRFToken: true`, and request `/sanctum/csrf-cookie` before the first login.
5. **Folder structure:**
   ```
   src/
     api/            (axios + functions per resource)
     components/     (ui, layout, forms, print)
     features/       (families, sheets, aid, settings, auth)
     hooks/
     lib/            (nationalId.ts, arabicDigits.ts, formatters.ts)
     pages/
     routes/
   ```
6. **Auth guard:** protected routes + redirect to login on 401.
7. **Utilities:** `toLatinDigits()` to convert Arabic digits, `formatCurrency()` (EGP), `formatDateAr()`.

---

## 11. Phase 9 — UI Pages

1. **Login.**
2. **Dashboard:** statistic cards + quick links (create disbursement sheet, create aid sheet).
3. **Families (list):** table with search, filters (program, status, family condition), pagination, and colored badges for statuses (A/B/C, eligible/ineligible).
4. **Add/Edit family form** (single page with sections, or a stepper):
   - **Section 1 — Mother data:** name, national ID (live validation), pension amount, family condition (A/B/C with Arabic labels), phone, "Is the mother the guardian?" (switch) — when off, guardian fields appear, mother status (eligible/ineligible), program.
   - **Section 2 — Father's death certificates:** dynamic list (father's name, death date, certificate number) + "add another father" button.
   - **Section 3 — Children:** dynamic list; for each child: name, **national ID (required)** which auto-fills gender and birth date, gender, education stage, child status, **a mandatory "reason" field that appears and is required when the status is set to ineligible**, and a **selector for the father's certificate** from the list above. "Add child" button.
   - Zod validation mirroring the backend rules, and display of API (422) errors under each field.
   - Warning when leaving without saving.
5. **Family details page:** shows all data, plus children's status history (reason and date of change), and optionally the family's disbursement and aid history.
6. **Disbursement sheets:**
   - List of sheets + "Create new sheet" button (choose month / year / **program**).
   - Sheet page: items table, amount editing (draft), exclude a family, "Finalize" button, "Print" button.
7. **Aid sheets:**
   - Creation wizard: (1) title, aid type (in-kind/cash), date, item, unit, and default quantity; (2) choose cases: "all eligible" or a **manual selection table** with checkboxes, search, filters, "select all / clear all", and a selected-count; (3) review and save.
   - Sheet page: edit quantities, add/remove families, finalize, print.
8. **Settings (admin):** sponsorship and aid values, user management.

All pages: loading, error, and empty states; success/failure toasts in Arabic; delete confirmation dialogs.

---

## 12. Phase 10 — Printing (A4 RTL)

Use **browser printing** (`window.print()`) with dedicated CSS, since it renders Arabic accurately and allows "Save as PDF":
- A `PrintLayout` component + `@media print` + `@page { size: A4; margin: 12mm; }`.
- Hide the sidebar and buttons when printing.
- Page header: "الجمعية الشرعية الرئيسية" (Main Sharia Society) + the sheet title.
- Repeat the table header on every page (`thead { display: table-header-group; }`) and avoid row breaks (`tr { break-inside: avoid; }`).
- Page numbering line and an approval/signature box at the end of the sheet.

### 12.1 Monthly disbursement sheet — column order (Arabic headers)
| مسلسل (Serial) | اسم الوصي (الأم) (Guardian name — the mother) | عدد الأولاد (Number of children) | المبلغ (Amount) | تفقيط المبلغ (Amount in words) | تاريخ الصرف (Disbursement date) | التوقيع (Signature) |
|---|---|---|---|---|---|---|

- Title: "كشف صرف شهر {Arabic month name} {year}" + program name (the sheet is always per program).
- Disbursement date = end of month, automatic.
- A totals row at the end (total children and total amounts).
- Arabic Gregorian month names (يناير، فبراير، مارس…).

### 12.2 Aid sheet — column order (Arabic headers)
| مسلسل (Serial) | اسم الوصي (الأم) (Guardian name — the mother) | الكمية (Quantity) | التوقيع (Signature) |
|---|---|---|---|

- **Top of the report (as the title):** aid type (in-kind/cash) + aid title + aid date. Example: "كشف عطاء رمضان — عيني (كرتونة غذائية) — بتاريخ 2027/03/01" (Ramadan aid sheet — in-kind (food box) — dated 2027/03/01).
- For cash: the quantity column shows an amount in EGP; for in-kind it shows a count with the unit.

---

## 13. Phase 11 — Seed Data

- Seeder for default settings and the admin user.
- Factories + a demo-data seeder (~30 families with varied children, including ineligible ones with reasons, and families whose guardian is not the mother) **for development only** (must not run in production). Use **generated, formally valid but fictitious** national IDs, not real ones.

---

## 14. Phase 12 — Quality and Deployment

1. **Backend:** Laravel Pint for formatting, and `php artisan test` must pass fully.
2. **Frontend:** ESLint + `tsc --noEmit` + `npm run build` with no errors.
3. **Backups:** document daily database backup steps in the README.
4. **Production:**
   - `APP_DEBUG=false`, `php artisan config:cache route:cache`.
   - Serve the frontend (static build) and the API on the **same domain** (e.g., Nginx serves `/` from `dist` and `/api` via PHP-FPM) so Sanctum cookie mode works without complications.
   - HTTPS is mandatory; cookies `secure` and `same_site=lax`.
5. **README.md** includes: requirements, local run, running tests, environment variables, deployment steps, and the actually installed versions.

---

## 15. Final Checklist (Definition of Done)

- [ ] A full family (mother + death certificate + several children) can be entered from the UI and saved in a single operation.
- [ ] Invalid or duplicate national IDs (mother and children) are rejected with a clear Arabic message; Arabic-Indic digits are accepted.
- [ ] Child national ID is required; gender and birth date are derived from it and validated.
- [ ] Setting a child to ineligible requires a reason, and the reason and date are stored and visible.
- [ ] A monthly disbursement sheet is generated **per program**, includes only eligible families, correct eligible-children count, correct tafqeet, and an end-of-month date.
- [ ] A finalized sheet cannot be edited, and two sheets for the same program and month cannot be created.
- [ ] An aid sheet (in-kind and cash) can be created for all eligible families and for a manual selection; the title shows the type and date.
- [ ] Printing works on A4 with correct RTL, repeated table header, and totals.
- [ ] Permissions (admin/operator) are implemented and tested.
- [ ] All tests and the build pass, and the README is complete.

---

## 16. Confirmed Decisions (answers from the Society)

| # | Question | Decision | Where applied |
|---|---|---|---|
| 1 | Role of the pension value | **Display only**; does not affect the amount or eligibility | §2.2, §4.2 |
| 2 | Does sponsorship vary by education stage/age? | **No** — a single flat value | §2.2, §4.5 |
| 3 | Extra fields for the elderly? | **No** — same family fields, no additional ones | §2.6 |
| 4 | Guardian fields when the guardian is not the mother | **Yes** — required | §2.3, §4.2 |
| 5 | Child national ID | **Required** (and unique) | §4.4, §5, §11 |
| 6 | Monthly sheet | **One sheet per program** (program is required) | §4.6, §8.3, §12.1 |
| 7 | Child eligibility cut-off by age | **Manual, with a mandatory reason** | §2.1, §4.4, §5 |
| 8 | Tafqeet wording and piasters | **Confirmed** as specified | §8.1 |
