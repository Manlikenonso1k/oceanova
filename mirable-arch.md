# Oceanova architecture and rules

**Status: approved and built. Read this before changing any code.**
When code and this file disagree, check the code, then fix this file.

## 1. Hard rules

1. **Iceland Beach is read-only.** Never edit, commit, push, deploy, or send test bookings, payments or form posts to icelandbeach.com or its repository. Study it, then write the code here.
2. **No shared resources with Iceland Beach.** Oceanova has its own database, payment accounts, webhook URL, mail account, deploy key and secrets.
3. **Oceanova keeps its own look.** Do not bring over Iceland's navy. Do not restyle the admin panel.
4. **This repository is public.** No keys, passwords, guest data, server paths or unfixed security details in code, docs, commits or issues.
5. **Build only an approved phase.** The owner approves the plan first, then each phase.
6. **Existing features keep working:** menu, orders, kitchen, bar, inventory, procurement, newsletter and table reservations.
7. **Nothing reaches `main` without passing tests.** `main` is what gets deployed.

## 2. Study with graphify before editing

Run it on a scratch copy, never inside the Iceland repository:

    pip install graphifyy
    mkdir -p /tmp/study && git archive HEAD | tar x -C /tmp/study
    cd /tmp/study && rm -rf public tasteit-master && graphify update .
    graphify explain "Booking"        # who uses this, before you change it

Do not commit `graphify-out/`. The graph finds connections; confirm behaviour by reading the code.

## 3. How it is built

| Part | Where |
|---|---|
| Framework | Laravel 12, PHP 8.3, Filament 3 at `/admin` |
| Public pages | `resources/views`, layout `layouts/site`, styles `resources/css/site.css` |
| 3D tour | `resources/js/tour` (three.js, drawn in code, no model files). Loaded on the home page only |
| Built assets | `public/build` **is committed**, because the server only runs `git pull`. Run `npm run build` and commit it after any change in `resources/js` or `resources/css` |
| `bookings` table | **Restaurant table reservations only.** Not rooms, not tents |
| Roles | `users.role` column plus spatie roles, joined in `User::hasRole()` |
| Stock | `InventoryService` with ingredients, orders and transfers |
| Mail | Blade emails in `resources/views/emails` |
| Starting data | `ResortSeeder` adds what is missing and never overwrites. Safe in production |
| Printable menu | `menu-pdf` still uses the older layout |

Branch `main` carries the scroll tour design. Branch `alt` carries a second front end on the same backend. Fix backend code on `main`, then merge it into `alt`.

## 4. Structure

| Table | Purpose |
|---|---|
| `room_types`, `rooms` | What guests choose, and the physical units staff assign |
| `room_bookings` | Dates, guest, unit, **price at time of booking**, status, payment status |
| `spaces` | Sellable options: Restaurant tent, Lounge tent, Both, Both + beachfront |
| `space_areas` | Physical areas each option uses |
| `space_bookings` | Same shape as room bookings |
| `group_enquiries`, `quotes` | Group form, then staff quote and payment link |
| `food_packages` | Student, Premium, Gold, Executive |
| `membership_plans`, `memberships`, `membership_visits` | Tiers and their length in days, cards, visits |
| `gate_devices` | Card readers at the entrance |
| `promotions` | Offers, codes and offer emails |
| `payments` | One row per attempt, for every paid item |
| `settings` | Owner-controlled switches and prices |

Do not reuse or rename the `bookings` table.

| Service | Only place that... |
|---|---|
| `AvailabilityService` | decides whether a room or area is free |
| `BookingWorkflowService` | changes a booking's status |
| `PricingService` | calculates a price or discount |
| `PaymentGatewayService` | talks to a payment provider |
| `GateService` | decides whether a card may enter |
| `MemberDiscountService` | gives the member discount on restaurant orders |

Controllers, admin buttons, callbacks and webhooks call these. They never carry their own copy.

## 5. Booking rules

- Check-in day is taken; check-out day is free.
- There are two tents. Each can be booked alone. "Both" uses the Restaurant tent **and** the Lounge tent. Booking any option blocks every option that shares an area.
- A guest at checkout holds the dates for a short time. The hold then expires by itself.
- Final availability check and save happen in one database transaction with row locks.
- **Full payment confirms a booking.** Paid but no longer free: staff review and alert, never a silent confirm or silent loss.
- Active members get 20% off tent bookings. This applies to every tier. The server checks the membership number **and** email; discounts do not stack, the best one wins.
- Each tent holds 500 people.
- Only a super admin can change a tier: its price, days, visits and discounts.
- Save the price on the booking. A later price change must not alter it.
- Use the Africa/Lagos date for "today".

## 6. Payment rules

- The server calculates every amount. Never trust the browser. Store whole kobo.
- Confirm only after asking the provider and matching reference, amount and NGN.
- Verify webhook signatures on the raw body. The callback and webhook can both arrive: credit once.
- Bank transfer can stay "processing". Do not mark it failed or ask the guest to pay again.
- Save the payment before sending email. A failed email never undoes a payment.
- Receipt links are signed.
- TGI Pay is the default provider. Callback `/payments/tgi/callback`, webhook `/webhooks/tgi`.
- With no payment keys set, the site takes booking requests and staff confirm them.
- The scheduler (`php artisan schedule:run`, every minute) releases unpaid dates and checks late payments. The site needs that cron job.

### Entrance cards

- Readers call `POST /api/gate/scan` with their own key. The card holds only its number; the server decides.
- A card works while the membership is paid, in date, not suspended and has visits left.

## 7. Guest data

- Collect only what is needed. Allergies are optional; genotype and health notes need clear consent.
- Encrypt health fields. Show them only to roles that need them. Never put them in emails, logs or exports.
- Every admin resource must state who can open it. Default is no access.

## 8. Front end

- Booking, prices, menu and contact are normal HTML and work without 3D.
- 3D loads after the page is usable. Offer a still version for weak phones, no WebGL, and reduced-motion settings.
- Compress photos before adding them. No new image over 300 KB without a reason.
- Never invent photos, reviews, awards, capacity or prices.

## 9. Tests required

Overlapping dates, two guests racing for one room, Both against Restaurant, expired holds, wrong amount, repeated webhook, bad signature, role access, and every existing public page.

## 10. Deploy

A push to `main` runs `.github/workflows/deploy.yml`: tests, then over SSH `git pull`, database backup, migrate, `ResortSeeder`, clear caches, and a check of `/up`. If the tests fail, nothing is deployed.

GitHub secrets: `HOST`, `USERNAME`, `SSH_KEY`, `PORT`, `DEPLOY_PATH`. Backups are in `storage/app/private/backups` on the server, the last 14 kept.

Never run `DatabaseSeeder` in production; it is for development only.
