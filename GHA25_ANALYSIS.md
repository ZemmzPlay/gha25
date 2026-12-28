# GHA25 — Project Analysis & Base Knowledge

Analysis date: 2026-11-17. Source: local folder `C:\wamp64\www\zemmz\gha25` (git repo `ZemmzPlay/gha25`, branch `main`).
Method: static read of routes, controllers, models, middleware, config, dependencies, git history. **The app was not run** (no PHP in the analysis sandbox) and not every view/admin screen was read. Items marked *(verify)* are inferences that need a quick check against the real DB/server.

---

## 1. What it is

The website + registration system for the **4th GHA – SCAI Shock Middle East Meeting, Kuwait, 16 January 2027** (a medical CME conference). Built by Zawaya (mail from `conferences@zawaya.me`). Reused every year since 2017 — the repo carries 2017–2025 leftovers.

Functions:
- Public site: home, about, program/sessions, faculty, committees, venue, contact, terms, past meetings, sponsors.
- Attendee registration (title, name, speciality, country, city, email, mobile, in-person vs virtual, workshops), Cloudflare Turnstile captcha, confirmation email (SendGrid SMTP).
- "Watch live" area for registered attendees (login, current/next session countdown, ask questions per session).
- Post-event evaluation form → CME certificate PDF (14 points, hard-coded).
- Admin panel (`/admin`): faculty, board, committees, moderators/panelists/speakers, program/sessions/lectures, slideshow, workshops, registrations (list, edit, print, import/export XLSX), exhibitors, blog, case submissions, Q&A moderation, check-in/out, prize draw, settings, page content, payment gateway, request logs.

## 2. Stack

| Layer | Detail |
|---|---|
| Framework | **Laravel 5.6.40** (2018, end-of-life), PHP `^7.1.3`, Blade views, no SPA |
| DB | MySQL, DB `gha_25`; session/cache = file, queue = `sync`, broadcast = log |
| Packages | dompdf 0.8.6 (certificates/PDF), maatwebsite/excel 3.1, simple-qrcode, milon/barcode, intervention/image 2, edvinaskrucas/settings, jenssegers/agent, sendgrid, twilio sdk, ziggy |
| Front end | Bootstrap/jQuery themes committed under `public/` (`public/plugins` alone = 11,442 files). `package.json` lists Laravel Mix 2/Vue 2 but they are essentially unused |
| Auth | Two guards: `admin` (table `users`, email+password) and `web` (model `Registration`, attendee) |
| Integrations | Cloudflare Turnstile (active), Twilio Verify OTP (disabled), Tap Payments KWD (disabled), SendGrid SMTP (active), Pusher keys present but broadcast=log |
| Env | Local WAMP on Windows, port 5200; timezone `Asia/Kuwait`; `.env` is git-ignored and was never committed (good) |

## 3. Architecture & code map

- `routes/web.php` (316 lines) is everything; `routes/api.php` is the empty stub. Admin routes in one `admin` middleware group (`RedirectIfNotAdmin`, guard `admin`).
- Fat controllers: `RegistrationController` (1,511 lines: registration, payment, OTP, evaluation, certificate, attendee login, live sessions), `GenericPageController` (816), `RegistrationsController` (admin, 394).
- ~45 models in `app/` (flat). Key: `Registration` (also the attendee auth user), `Payment`, `Workshop` + pivot `registration_workshops`, `Session`/`SessionLecture`, `EventDay`, `AgendaActivity` (check-in), `ConferenceQuestions`, `Configuration` (single row: payment mode/gateway, live flags, website password), `Log`.
- Middleware `logs` (`LogRequest`) wraps register / login / certificate-verify and writes a row to `logs`.
- Admin settings stored via the `settings` package (DB).

### Core flow today (registration)
1. `POST /registration` → Turnstile check → validate → workshop capacity + hard-coded mutually-exclusive workshop IDs (2↔5, 3↔6).
2. **`$freeRegistrationSpecial = true` is hard-coded**, so payment and OTP are skipped: a `Payment` row (amount 0, status "OTP NOT VERIFIED") is created, `Registration` created/updated, workshops attached, confirmation email sent, redirect to `/register/confirmation/{id}`.
3. The Tap payment code (KWD 20 / 10 virtual) and Twilio OTP code remain below as unreachable/dormant paths.
4. Attendee "login" (`/login`) = email + country code + mobile + registration ID → session → `/watch-live`.
5. After the event, admin marks `attended`; attendee uses `/certificate/verify` (ID *or* email *or* mobile) → if `attended`, PDF certificate downloads. `/evaluation` path exists but requires `paid_status == 1`.

## 4. Git / workflow

- 291 commits, branch `main` (+ `workshop-dropdown`). Two authors: Mouhamad Hamadani (recent), ZemmzPlay. Last commits 2026-11-06 → 2026-11-10 (renaming 3rd→4th meeting, event details, hiding unused options).
- Commit messages are almost all "update" — no history of intent. No PRs, CI, linting, or changelog.
- `workshop-dropdown`: 1 commit ahead, **207 behind** `main`; diff vs main deletes ~5,000 lines → stale. Do **not** merge; cherry-pick the one commit ("multiselect workshop selection") only if still needed (main already has multi-workshop selection in the controller).
- Tests: only the two default Laravel example tests. Effectively **no test coverage**.
- Schema: only **15 migrations** (plus 2 in `migrations/new/`) for ~45 models. The real schema (registrations extras, payments, workshops, sessions, lectures, configurations, logs, exhibitors, …) is **not reproducible from the repo** — it lives only in the existing DB. Seeders only cover users, faculty, questions, settings.
- Deployment: nothing in the repo (no CI, Dockerfile, deploy script). Unknown how prod is released *(verify)*.

## 5. Findings (ranked)

### Critical / High
1. **Admin credentials are committed.** `database/seeds/UsersTableSeeder.php` contains two real-looking admin emails with plaintext passwords, in git history. If those accounts exist in prod: change passwords now, then remove from the seeder (and consider history cleanup).
2. **Certificates are downloadable by anyone who knows an ID, email or mobile** (`/certificate/verify`, no auth, no throttle). IDs are sequential integers and exist-validation reveals whether an email/mobile is registered (enumeration). Personal data (full name) ends up on a CME certificate.
3. **No rate limiting anywhere** on public POSTs (`/registration`, `/login`, `/certificate/verify`, `emails/create`) nor on `/admin/login` (custom controller, no throttle). Open to brute force, spam registrations, email enumeration.
4. **Attendee login is weak**: email + phone + sequential ID — all guessable/known (ID sequential; email+phone may be scraped). OTP step exists in code but is disabled.
5. **Free-registration flow overwrites existing records.** If the email already exists and its payment is not `paid_status = 1` (which never happens in free mode), the submission **overwrites that person's name/phone/speciality** — anyone can alter another registrant's record by typing their email. Also duplicate-email protection is effectively off. *(verify against DB defaults)*
6. **`LogRequest` stores full request data and the entire response HTML** (PII: name, email, mobile) in the `logs` DB table for registration/login/verify and exposes it (plus XLSX export) in admin. Heavy DB growth + privacy risk (GDPR-style obligations apply to attendees from many countries).
7. **PDF certificate built by string-concatenating unescaped user names into HTML for dompdf 0.8.6** (old; has known security advisories). HTML injection into the PDF at minimum; escape with `e()` and upgrade dompdf. *(verify exploitability; default remote-fetch is off)*
8. **Framework EOL**: Laravel 5.6 / PHP 7.1 era, `symfony/http-foundation 4.4`, many transitive packages without security patches. Fine for a short-lived event site behind a WAF, risky as a long-term base.

### Medium
9. `AjaxController::postDelete` builds a class from user input (`"App\\" . model`) and deletes by id — an authenticated admin can delete any model (users, payments, config); no null check. `postDeleteFile` (`unlink($request->fileName)`) is not routed now — keep it that way or delete it.
10. Mass assignment: several admin controllers use `fill/update/create($request->all())`; many models (`Configuration`, `Payment`, `Question`, …) have no `$fillable`/`$guarded`. Admin-only, but combined with #1 it widens the blast radius.
11. File uploads (blog, board, committee, faculty images) use `getClientOriginalExtension()` — no mime/extension whitelist seen in the lines reviewed *(verify)*. Admin-only but would allow `.php` upload to `public/`.
12. Admin Blade views echo flash messages with `{!! !!}` (73 occurrences in total). Low risk if messages are server-built, verify none contain request input.
13. `Workshop::find($id)` result is used without a null check in registration (tampered workshop ID → 500). Capacity check and insert are not transactional → overbooking race under load.
14. Turnstile call uses `file_get_contents` with no error handling; any network failure → null → fatal error on registration.
15. Website "password gate" compares plaintext from DB with `==`.
16. Missing `CategoriesController` is routed (`/admin/categories*`) → 500 if opened.
17. `.env` is local-style (`APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost::5200` with a typo). Make sure production has `APP_DEBUG=false`, `APP_ENV=production`.
18. `/register/confirmation/{id}`, `/register/{slot}/{id}/print` are enumerable by ID (low impact: just a view).

### Maintainability / debt
- Hard-coded per-event values in code: price (20/10 KWD), CME points (14), workshop exclusion IDs, `2023-12-13` date skip, "Session/Awards/Closing" title matching for live sessions, sender `conferences@zawaya.me`, event text across ≥10 views. Every new edition = edit code in many places.
- Duplicated Tap request code in two places; ~half the controller files are commented-out code; old views (`2017*.blade.php`, `*_BEFORE_NEW_DESIGN*`, `faculty_OLD`), `TestController`, public `test/howtocert` route.
- Duplicate route names (`pages.register` ×3), `Route::get('/logout')` defined twice (admin/web).
- 13k tracked files mostly vendor-themes in `public/plugins` and committed `public/build`.
- Queue is `sync`: emails (SendGrid) block the user request; a mail failure is only logged.
- Timezone Asia/Kuwait vs `date()`/`strtotime()` usage for live-session windows — consistent only because app timezone is set; server clock matters.

## 6. Open questions (need the real environment)
1. Where is prod hosted, how is it deployed, which PHP version runs there?
2. Is registration meant to stay **free** for this edition (hard-coded flag), or will Tap payment/OTP return? Which of KWD pricing and workshop fees apply?
3. Are the seeded admin accounts still active in prod?
4. A current DB dump (schema) — needed to rebuild migrations and to verify items 5, 13.
5. Is `/watch-live` + live Q&A and the certificate/evaluation flow used for this edition, or only registration + information pages?
6. Is there a staging copy? Any WAF/Cloudflare in front (Turnstile suggests Cloudflare)?

## 7. Recommended plan

**P0 — this week (hours, low risk)**
1. Rotate admin passwords; delete credentials from `UsersTableSeeder.php`.
2. Add `throttle` middleware to `/registration`, `/login`, `/certificate/verify`, `/admin/login`, `emails/create`.
3. Production `.env` check: `APP_DEBUG=false`, `APP_ENV=production`, correct `APP_URL`; confirm `.env` and `storage/` are not web-reachable.
4. Stop `LogRequest` saving `response_data`; mask email/mobile in `request_data`; purge old rows.
5. Fix registration overwrite: if the email already exists, don't update the record (reject or send them a login/edit link).
6. Escape names in the certificate HTML (`e()`), null-check workshops, wrap Turnstile call in try/catch.

**P1 — before 16 Jan 2027**
7. Certificate/verify: require a second factor (email + mobile match, or a signed token sent by email); use non-sequential public IDs (UUID/hash) for attendee login and URLs.
8. Dump the DB schema → create baseline migration(s); add seeders for non-secret reference data.
9. Make per-event values configuration (event name/date, price, points, workshop exclusions) instead of code edits.
10. Delete dead code/views/routes and the stale `workshop-dropdown` branch; add minimal feature tests for register → email → login → certificate.
11. Queue emails (database/redis driver) with retry; add basic monitoring/log rotation.

**P2 — after the event**
12. Upgrade path: Laravel 5.6 → current LTS in steps (or rebuild the public site + admin on a supported version), PHP 8.x, dompdf ≥ 2.
13. Split `RegistrationController`, move payment/OTP into services, introduce Form Requests and policies for admin, add CI (lint + tests) and a deploy script.

## 8. Quick reference
- Run locally: WAMP + MySQL `gha_25`, `php artisan serve --port=5200` (or vhost), `.env` per `.env.example` plus TWILIO_*, TURNSTILE_*, RECAPTCHA_*, MAIL_* (SendGrid), Pusher keys.
- Key files: `routes/web.php`, `app/Http/Controllers/RegistrationController.php`, `app/Http/Middleware/LogRequest.php`, `app/Registration.php`, `app/Classes/TwilioVerify.php`, `config/auth.php`, `database/seeds/UsersTableSeeder.php`, `resources/views/index.blade.php` (event text), `resources/views/emails/*`.
- Admin entry: `/admin/login`. Attendee login: `/login`. Live: `/watch-live`. Certificate: `/certificate`.
