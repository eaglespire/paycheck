# Paycheck guide

How to run, try and look after the app. It is updated whenever a feature is added, so it should match the code on this branch.

**Contents**

1. [Running it locally](#1-running-it-locally)
2. [Paystack](#2-paystack) (and the AI that reads statements)
3. [Commands and the schedule](#3-commands-and-the-schedule)
4. [What's built so far](#4-whats-built-so-far)
5. [Settings you can change](#5-settings-you-can-change)
6. [The API](#6-the-api)
7. [Tests and code checks](#7-tests-and-code-checks)
8. [Before going live](#8-before-going-live)
9. [Known gaps and open questions](#9-known-gaps-and-open-questions)

---

## 1. Running it locally

**Stack:** Laravel 13 on PHP 8.3, MySQL, Tailwind 4 with Alpine, served by Laravel Herd at <http://paycheck.test>.

### First time

```bash
composer run setup        # installs packages, creates .env, migrates, builds assets
php artisan banks:sync    # loads the bank list from Paystack (needs the Paystack key)
php artisan billing:sync-plans   # creates the subscription plans on Paystack (see section 2)
```

Herd serves the site, so there's no need for `php artisan serve`.

### Every day

```bash
composer run dev
```

This runs the queue worker, the log viewer and the Vite dev server together. **Keep it running.** Emails (invitations, trial reminders, failed payments) and all Paystack webhook handling go through the queue, so nothing happens without it. If the page looks unstyled or says "Unable to locate file in Vite manifest", the Vite part isn't running.

`composer run dev` does **not** run the scheduler. To try scheduled jobs, run the command by hand (section 3) or leave `php artisan schedule:work` running in another terminal.

### Email

Mail goes out over the SMTP settings in `.env`. Point them at a test inbox such as Mailtrap or Herd Pro's mail catcher, so no real person is emailed while testing.

### A public URL

Paystack can't reach `paycheck.test`. To receive webhooks locally, expose the site with a tunnel (`herd share`, or ngrok) and set `APP_URL` to that address while testing. Set it back afterwards, or links in emails will point at the tunnel. The pages keep working on both addresses either way: the API accepts the login session from whichever address the page was served on (`config/sanctum.php`).

The app trusts the tunnel's `X-Forwarded-*` headers only when the request comes from this machine (`127.0.0.1`), which is where the tunnel runs. That's what lets signed links, such as email verification, work through `https://…ngrok-free.dev`. Open emailed links on the tunnel address, not on `paycheck.test`, because a link only works on the address it was made for.

### Two databases

| Database | Used by |
| --- | --- |
| `paycheck` | The app you click around in |
| `paycheck_testing` | The test suite only (set in `phpunit.xml`); tests wipe it |

---

## 2. Paystack

Paystack is used for three things: the bank list, checking the name on a bank account, and subscriptions.

### Keys: the rules

- Keys live **only** in `.env`, which git ignores. Never commit them, paste them into chat, or print them.
- Use **test keys** (`sk_test_…`, `pk_test_…`) locally.
- **Live keys** go only into the production server's environment variables.
- `.env.example` holds empty placeholders only.
- Tests never use your keys: `phpunit.xml` sets fake ones, and every test blocks real HTTP calls.

### Test-mode limits

- **Account name checks:** test keys allow only **3 real name lookups a day**. After that Paystack answers "daily limit exceeded"; the app shows the account as "couldn't check" and still lets you add it. Paystack's test bank code `001` doesn't count against the limit.
- **Test card for checkout** (from Paystack's docs): `4084 0840 8408 4081`, any future expiry, CVV `408`. If asked, the PIN is `0000` and the OTP is `123456`.

### Subscriptions: setup

1. **Create the plans on Paystack:** `php artisan billing:sync-plans`. Run it once, and again whenever a price in `config/plans.php` changes or VAT is switched on. It only creates plans that are missing, so running it twice is harmless. Test and live plans are kept apart automatically, based on the key.
2. **Keep the queue running** (`composer run dev`). Webhooks and setting up renewals are handled in the background.
3. **Add the webhook URL** in the Paystack dashboard (Settings → API Keys & Webhooks): `https://<your public URL>/api/webhooks/paystack`.

Without the webhook, checkout still works, because the page Paystack sends you back to confirms the payment. You won't get renewals, failed-payment notices or cancellations made on Paystack's side. The daily `billing:check` catches up on missed renewals, but only after half a day.

### How a payment flows

1. The owner picks a plan on the Billing page and goes to Paystack's checkout.
2. When they return (`/billing/callback`), or when the `charge.success` webhook arrives, the app asks Paystack directly whether the payment succeeded. A forged return link can't unlock a plan.
3. The app then asks Paystack, in the background, to charge the same card every month from the end of the trial or paid month.
4. Renewals, failures and cancellations arrive as webhooks. Each webhook is checked against its signature, stored once in `paystack_events`, and handled by a queued job.

If a webhook fails to process, its error is saved on the `paystack_events` row (`last_error`) and the job retries.

### The AI that reads statements (OpenAI or Anthropic)

StatementIQ sends each uploaded PDF to an AI to read the rows. `STATEMENTS_AI_DRIVER` in `.env` picks who: `openai` (the default) or `anthropic`. Both get the same instructions and must answer in the same shape (`app/Services/Statements/ReadingInstructions.php`), so switching needs no other change.

- The keys go in `.env` as `OPENAI_API_KEY` and `ANTHROPIC_API_KEY`, with the same rules as the Paystack keys: never commit them, paste them into chat, or print them. Only the chosen provider's key is needed. Create one at platform.openai.com or console.anthropic.com.
- **A key already set in your terminal wins over `.env`.** If `OPENAI_API_KEY` or `ANTHROPIC_API_KEY` is exported in your shell (some AI tools do this), the app uses that one, or an empty one. Run with `env -u OPENAI_API_KEY -u ANTHROPIC_API_KEY …` if that happens.
- **Every real reading costs money.** Prices per million tokens (in / out): `gpt-6.3-astra` $8 / $40, `gpt-6-luna` $0.10 / $0.50, `claude-opus-5-5` $4 / $20, `claude-haiku-5-5` $0.10 / $0.50. A short statement on a flagship model is roughly $0.20–0.30; on the small models, a cent or less. Tests never call either provider: they use a fake reader (`tests/Fakes/FakeStatementReader.php`) or faked HTTP replies.
- **Choosing the model:** set `STATEMENTS_OPENAI_MODEL` (or `STATEMENTS_ANTHROPIC_MODEL`) in `.env`. Each upload records the model it was read with and the tokens it used (`uploads.ai_model`, `ai_input_tokens`, `ai_output_tokens`). The default is `gpt-6-luna`: in a trial on three real statements (Zenith and FirstBank, 1–2 pages each) it passed the balance check on all of them, with every date, amount and balance identical to the flagship `gpt-6.3-astra`, for about $0.001–0.002 a statement. Still to try before going live: long statements (10+ pages), scans, and other banks (GTBank, Access, UBA, Moniepoint, OPay). If a bank's statements fail the check on `gpt-6-luna`, compare them on `gpt-6.3-astra`.
- OpenAI is asked not to keep the request (`store: false`).
- **Category suggestions** also use OpenAI (`app/Services/Categories/OpenAiCategorySuggester.php`). Only each uncategorised row's description, money in or out, and amount are sent, with the business's category names: no dates, balances, account numbers or business name. Rows with the same description are sent once, in batches of 200. The answer can only be one of those names or "not sure". Cost is well under a cent a statement on `gpt-6-luna` (`STATEMENTS_SUGGESTIONS_MODEL`). They're off with `STATEMENTS_AI_SUGGESTIONS=false`, without an `OPENAI_API_KEY`, or when `STATEMENTS_AI_DRIVER=anthropic`. Tests use a fake (`tests/Fakes/FakeCategorySuggester.php`).
- Real sample statements used for testing stay **outside the repo**. Never commit a real statement.

---

## 3. Commands and the schedule

| Command | What it does | Scheduled |
| --- | --- | --- |
| `php artisan banks:sync` | Updates the bank list from Paystack | Mondays 03:00 |
| `php artisan billing:check` | Sends trial reminders, catches up with Paystack, expires lapsed subscriptions | Daily 06:00 Lagos time |
| `php artisan billing:sync-plans` | Creates any missing plans on Paystack | Run by hand |
| `php artisan audit:forget-request-details` | Clears IP addresses and browser details from activity entries over 12 months old | Monthly, 1st at 04:00 |

In production, the schedule needs one cron entry: `* * * * * cd /path/to/app && php artisan schedule:run`.

---

## 4. What's built so far

### Landing page (`/`)

The public home page, built around what bank apps can't show: turnover across every account against the ₦100m small-company threshold, transfers between your own accounts left out, and missing months flagged. It has a preview of the Money page, how it works, the banks it reads, features, the three tools (Statements live, Payments and Invoices coming soon), a section for accounting firms, pricing and common questions. Prices, plan features and which plans say "Coming soon" come from `config/plans.php`; the trial length comes from `config/billing.php`, so the page changes when those do. Signed-in visitors see **Go to dashboard** instead of the sign-up buttons. There are no testimonials or usage figures; add real ones when you have them. The bank logos are the ones in `public/images/banks`.

### Accounts

Sign up, log in, email verification and password reset. Unverified users can't reach the app, except to accept an invitation (accepting one verifies the email). Deleted users are soft deleted, and their email stays taken.

### Businesses and roles

A person can belong to many businesses, and switches between them in the sidebar. A business is either a **Business** (a company that sells things) or an **Accounting firm** (a company of accountants that keeps the books for other businesses, its **clients**). In the code, an accounting firm is called a *practice* (`BusinessType::Practice`, `practice_id`).

The CAC number and TIN are optional, but if entered they must look right:
- **CAC number:** a prefix (`RC`, `BN`, `IT`, `LP` or `LLP`) and up to 8 digits. It's saved as e.g. `RC 1234567` however it was typed.
- **TIN:** `12345678-0001` (FIRS) or 10 digits (JTB). Spaces are removed.

This checks the format only, not that the number is real (see Known gaps). The rules are in `app/Rules/CacNumber.php` and `app/Rules/TaxId.php`.

New users choose on the welcome screen ("I run a business" or "I'm an accountant or bookkeeper"), and the next form sets up that type without asking again. An accounting firm isn't asked about professional services, because it always sells them. **Add a business** in the account menu shows the type picker, because nobody has chosen yet.

| What | Owner | Accountant | Staff |
| --- | :-: | :-: | :-: |
| See the business, team and bank accounts | ✓ | ✓ | ✓ |
| Invite, remove and change roles | ✓ | | |
| Add, rename and remove bank accounts | ✓ | ✓ | |
| See the activity log | ✓ | ✓ | |
| Billing | ✓ | | |
| Leave the business (needs password) | | ✓ | ✓ |

Someone who isn't a member gets "not found", not "forbidden", so outsiders can't tell a business exists.

**Accounting firms:** everyone in a firm (its owner and staff alike) is an **Accountant** in each of its client businesses, without being invited. If they already have a higher role there (Owner), that wins. The client's own people get nothing in the firm.

### Team and invitations (`/b/{business}/team`)

- The owner invites people by email as Staff or Accountant. Links expire after 7 days. Re-inviting the same address replaces the old link.
- The owner can resend, cancel, change roles and remove people.
- Members can leave by confirming their password.

### Clients (`/b/{business}/clients`, accounting firms only)

- The page lists the firm's clients with their owner, the date they became a client, and who pays: **Your plan** (the firm), **Own plan** (the client) or **Read-only** (nobody). Everyone in the firm can see it and open any client.
- **The firm pays:** a client has full access if either its own plan or the firm's plan is active. A covered client sees no billing banner, and its Billing page says the firm pays.
- **Add client** (firm owner only) has two choices:
  - **New to Paycheck** creates a new business for someone not on Paycheck yet. For now the firm's owner becomes its owner; handing ownership to the real owner comes later. The client gets no trial of its own, because the firm covers it.
  - **Already on Paycheck** sends a request to the business owner's email address. The firm always sees "Request sent", whether or not that address has an account, so nobody can use it to find out who's on Paycheck. Sending to the same address again replaces the old link.
- **The owner's side of a request:** the email links to `/link-requests/{token}`. The owner logs in with the address it was sent to (or signs up with it, which verifies the address), picks which of their businesses to link, and accepts or declines. No password is needed. Someone without a business is asked to add one first and is brought back to the request. If the business already has a firm, the page warns that accepting replaces it, and the change is logged in both firms. Only an Owner can accept, and only for a Business (not a firm).
- **Requests tab** on the Clients page: requests that are Waiting (with time left), Declined or Expired. The firm owner can Resend (a new 7-day link) or Cancel/Remove. Staff can see the list but not change it. The firm gets no email when a request is declined; it shows on this tab. Accepted requests leave the list, because the business is now under Clients.
- Requests expire after 7 days and share the invitations sending limit (30 an hour). Sending, resending, cancelling, accepting and declining are all logged.
- **Remove** (firm owner, on the Clients page) or **Remove firm** (client owner, on the client's Team page) ends the link. Both need a password, are limited to 6 tries a minute, and are logged in both businesses' activity logs. Nothing is deleted.
- The business switcher lists clients under "Clients of {firm name}".
- Not built yet: the 10-client limit on the Accountant plan.

To try it: create an Accounting firm from the account menu ("Add a business"), give it a plan (or use its trial), then open **Clients** in the sidebar and add one. Invite a second person to the firm as Staff, and they'll see the client too.

To try a request: on the firm's Clients page choose **Add client → Already on Paycheck** and enter the email of another account that owns a Business. Open the email in your test inbox, log in as that person (a private window helps) and accept. The business then appears under the firm's Clients.

### Bank accounts (`/b/{business}/bank-accounts`)

- Pick a bank from Paystack's full list (with logos and search) and enter the 10-digit account number.
- The app asks the bank whose name is on the account and shows it before you save. A match shows a **Verified** chip. The check is done again on the server, so it can't be faked. A lookup is remembered for 10 minutes so Paystack isn't asked twice, and each person can do 10 a minute.
- The bank and account number can't be changed after adding; only the name can.
- Removing an account keeps its transactions, which still count toward turnover. Adding the same account again restores it.
- **Ready to upload** shows on every naira account; dollar accounts say **Naira only for now**.

### Statements (`/b/{business}/statements`, owner and accountant)

StatementIQ, step 1 of 3: upload a bank statement PDF and get its rows as records, checked against the statement's own balances. Staff can't see statements; only the owner can delete one.

- **Uploading:** choose the account and a PDF (up to 10 MB). Files are stored privately (`storage/app/private/statements/…`), never in a public folder. Uploading the same file again opens the first copy instead of reading it twice.
- **Locked PDFs** are turned away with instructions to save a copy without the password. Dollar accounts can't take statements yet.
- **Reading** happens in the background (the `ReadBankStatement` job) and takes about a minute; the page updates itself when it's done. Any bank's layout works, typed or scanned, because the AI reads the PDF.
- **The balance check:** every row's balance must follow from the row before, and opening balance + money in − money out must equal the closing balance. A statement that passes, and whose account number matches the chosen account (masked numbers like `012****789` are compared on the digits shown), is marked **Balances add up**. Otherwise it's **Needs a look**, with the reason and the rows that don't follow highlighted. Every row is saved either way.
- **Overlapping statements:** a row already saved from another statement of the same account is skipped, but only when its date, amount, direction, reference **and running balance** all match. Without a running balance, two identical payments could be real, so both are kept.
- **Couldn't read** (not a statement, not naira, too long, unclear) shows the reason. If the AI service is down, the job tries 3 times over about 6 minutes, then asks for the statement to be uploaded again.
- **Monthly allowance:** Starter 5, Business 20 (from `config/plans.php`). A trial gets the Starter allowance. Failed readings don't count; deleted statements do. A client covered only by its accounting firm's plan has no limit of its own for now. Uploading needs an active plan.
- **The statement page:** a balance card (closing balance, change over the period and a running-balance chart), a **Review** checklist (balances, account number, how many rows are categorised, rows saved), and **Money in / Money out** cards that split each total by category (the biggest four, then everything else, then what isn't categorised yet). Below them the rows are grouped by day, with a search box (description, reference, amount or category) and filters. On a statement of more than 250 rows the split covers the rows on the current page only.
- **Categorising (step 2a):** click a row's category pill to open a searchable picker that only offers categories that fit (income only for money in, expenses only for money out; transfers and financing for either). Type to narrow it and press Enter to pick the first match. Filters show all rows, those not categorised, suggested, those that don't add up, money in and money out. Tick rows to file several at once.
- **Rows like this one:** after you categorise a row, if other rows share its words (e.g. "NIP TRF FROM CHIOMA OKEKE"), a card offers to file them too. Saying yes saves a **rule**, so rows with those words are filed for you on future statements and marked **auto**. Rows someone filed by hand are never changed by a rule.
- **Built-in rules** file obvious bank lines (SMS alert fees, stamp duty, maintenance fees, EMTL, airtime, electricity, reversals) as each statement is read. They're in `app/Services/Categories/BuiltInRules.php`, and skip any category that's been archived.
- **Correcting rows:** the pencil on a row (it shows on hover) opens a side panel that corrects its date, description, amount, direction, balance or reference; you can also delete a row or add a missing one. The balance check runs again after every change, so a statement can move from **Needs a look** to **Balances add up**. Corrected rows are marked, and every change goes into the activity log with the old and new values. Rows can't be changed while a statement is still being read.
- **AI suggestions (step 2b):** after the rules run, the rows still uncategorised get a suggested category from AI, shown as a purple chip in place of the picker (the chevron next to it opens the picker if you want something else). **Accept** files the row (and offers "rows like this" as usual); **Accept N suggestions** files them all; a **Suggested** filter lists them. Suggestions never count toward turnover until accepted, and they're dropped when a row gets a category or its description or direction is corrected. **Suggest categories** asks again (for older statements, or after editing categories); it takes a few seconds and is limited to 3 times a minute. If the AI can't be reached, reading still finishes without suggestions.
- **Money moved between your own accounts (step 3a):** when a business has statements for more than one account, money sent from one to another shows up twice: once as money out, once as money in. Paycheck pairs the two halves as each statement is read (and when a row is added or corrected), files both under **Between own accounts**, and links each to the other ("Moved to Access Bank ··3450"). Paired rows never count as income or spending, and skip the rules and the AI.
  - Two rows can be halves if they're in different accounts of the same business, one money in and one money out, for exactly the same amount, and at most **3 working days** apart (weekends are skipped, so Friday → Monday is 1 working day; public holidays aren't). Either the transaction date or the value date can be used, whichever are closest.
  - Paycheck pairs on its own only when it's sure: the closest match is within 1 working day and is the only one that close, or it's the only possible match at all; and it has to be sure in both directions. Otherwise the row shows **Possibly moved to/from another of your accounts** with up to three choices and **Yes, pair them**.
  - Rows someone filed by hand are never paired automatically. Choosing another category for either half, correcting its amount, date or direction, deleting it, or deleting its statement unpairs both halves (the other half goes back to uncategorised). The ✕ on the link does the same. Confirming and undoing a pair go into the activity log.
- Not built yet: password-protected PDFs, CSV statements, bulk upload for firms.

To try it: put an `OPENAI_API_KEY` in `.env` (or set `STATEMENTS_AI_DRIVER=anthropic` and add an `ANTHROPIC_API_KEY`), keep the queue running (`composer run dev`), add a naira bank account, then open **Statements** in the sidebar and upload a PDF statement.

### Money (`/b/{business}/money`, owner and accountant)

Income across all the business's accounts for a financial year, worked out from its statements (step 3b). The numbers come from one place, `app/Services/Money/SummariseMoney.php`, which the overview card and the API use too.

- **Turnover** is money in filed under an income category (by a person, a rule or matching). Money moved between the business's own accounts, reversals, loans, owner money and AI suggestions nobody has accepted don't count. Money in with no category yet is shown apart, as a striped strip on the bar and in the card, because it could be income; it's never counted until someone files it.
- **The threshold card** shows turnover against the ₦100m small-company threshold, turns amber at 80% (`tax.small_company.warning_percent`) and says when it's over. Once **3 months** have statements for every account, it projects the year from their average ("about ₦107M this financial year") and, if that would pass ₦100m this year, the month it would. Professional services firms see their income without a threshold or projection.
- **Statements on file** is a grid of each naira account by month, from the periods printed on statements that were read: covered, part of the month, missing (a month that's over with no statement) or not due yet. A covered square opens its statement; a missing one opens the upload with that account chosen (`/statements?upload=1&account=…`). An account opened mid-year shows its earlier months as missing.
- **Month by month**: a chart of income with uncategorised money in on top, and a table of income, spending, money moved between accounts and uncategorised money in.
- A picker shows earlier financial years once they have rows. The page works on a read-only business.
- **Download year-end pack** (step 3c) gives an Excel file for the financial year shown, built with openspout (`app/Services/Money/BuildYearEndPack.php`) from the same figures as the page. Sheets: **Summary** (business details, turnover against the threshold, projection, totals, month by month, how turnover is worked out), **By category**, **Transactions** (every row in the year across all accounts, with how it was filed, its other half if it's a transfer, its statement, and any AI suggestion in a column of its own, never as the category), **Transfers between accounts** (one line per pair) and **Missing statements** (each account and month to ask for). Amounts are numbers and dates are dates, so they add up and sort. It works on a read-only business, is limited to 10 downloads a minute, and each download goes into the activity log.
- The overview's turnover card is live for the owner and the accountant, with a link here. Staff don't see it, since they can't see statements.

### Categories (`/b/{business}/categories`, owner and accountant)

Every business starts with 17 categories in four kinds: income (only money in under these counts toward turnover), expenses, transfers and financing.

- **Add, rename or archive** categories. A category that rows use can't be deleted, only archived, so those rows keep it; archived ones are hidden from the pickers and tucked away on this page, and can be restored.
- **Rules** saved from the statement page are listed here, newest first, and can be deleted. Deleting a rule doesn't change rows it already filed.
- Changing categories and rules needs an active plan.

### Light and dark mode

The account menu (bottom of the sidebar) has a **Theme** switch: Light, Dark or System. System follows the device and changes with it. The choice is saved in the browser (`localStorage`), not the account, so each device can differ. The theme is set before the page draws, so there's no flash of the wrong one. Every screen supports both, including the login and sign-up pages (which follow the device, or the last choice made in that browser). The landing page has its own sun/moon button in the top bar. When adding a screen, give each colour class its `dark:` partner, using the same palette: page `bg-black`, cards `bg-gray-900`, rings `ring-white/10`, muted text `gray-400`, brand accents `brand-400`.

### Activity log (`/b/{business}/activity`)

- Every change to the business is recorded: team changes, bank accounts, billing and accounting-firm links. Entries can't be edited or deleted.
- Sign-ins, failed sign-ins, sign-outs and password resets are recorded too, but against the person rather than a business, so they don't appear on this page yet.
- Only the owner and the accountant can see it. Times are shown in Lagos time.
- IP addresses and browser details are cleared after 12 months.

### Billing (`/b/{business}/billing`, owner only)

- **Trial:** an owner's **first** business gets a 14-day free trial, with no card needed. Later businesses start without one, and deleted businesses still count. The sidebar shows the days left.
- **Plans:** Starter ₦7,500 and Business ₦25,000 a month are on sale. Compliance and Accountant show as "Coming soon".
- **Paying during the trial** starts the paid month when the trial ends, so no free days are lost.
- **Failed renewal:** the owner is emailed and keeps full access for a **7-day grace period** while Paystack retries. Every member sees a red banner.
- **Change plan:** takes effect at the next billing date. There's nothing to refund or prorate, and choosing the current plan again undoes a scheduled switch.
- **Cancel:** needs the owner's password. Access runs to the end of the paid month, and **Resume** is possible until then.
- **Update card:** opens a Paystack page.
- **No plan:** the business becomes read-only. Everyone can still view and export, and members see an amber banner. Nothing is ever deleted.
- **Card data:** only the card's brand, last four digits and expiry are kept. Paystack's card code is encrypted.

| Status | Meaning | Has access? |
| --- | --- | --- |
| Free trial | Within the 14 days | Until the trial ends |
| Active | Paid and renewing | Yes |
| Payment failed | A renewal failed | Until the grace period ends |
| Cancelled | Won't renew | Until the paid month ends |
| Not subscribed | No trial or plan left | No (read-only) |

---

## 5. Settings you can change

Prices, limits and tax rules live in `config/`, not in the code.

| File | What's in it |
| --- | --- |
| `config/plans.php` | Plan names, prices (in kobo), features, limits, and which plans are on sale |
| `config/billing.php` | Trial length (14 days), reminder timing (3 days before), grace period (7 days), VAT switch (off, 7.5%) |
| `config/tax.php` | Small-company thresholds: ₦100m turnover, ₦250m fixed assets; the warning on the Money page at 80% of the turnover threshold (`warning_percent`) |
| `config/banks.php` | Our overrides for banks (short names, logos, popular banks), plus name-check limits |
| `config/statements.php` | Largest upload (10 MB); which AI reads statements (provider, model, effort, output limit, timeouts); category suggestions (on/off, model, batch size); and how far apart the two halves of a transfer between own accounts can be (`transfers.within_working_days`, 3) and how close for Paycheck to pair them on its own (`transfers.sure_within_working_days`, 1) |
| `config/businesses.php` | Invitation expiry (7 days), sending limit (30 an hour), and accounting-firm request expiry (`link_requests.expire_after_days`, 7 days) |
| `config/audit.php` | When IP and browser details are cleared (12 months) |
| `config/app.php` | `display_timezone`: the timezone people see (Africa/Lagos) |

After changing a price or switching VAT on, run `php artisan billing:sync-plans`. Existing subscribers keep their old price until they change plan.

Money is always stored as whole **kobo** (₦25,000 = `2500000`).

---

## 6. The API

The pages use the same API that the mobile app and outside developers will use.

- **Base URL:** `/api/v1`
- **Authentication:** Laravel Sanctum. The pages use the login session; other apps use a token.
- **IDs:** records are identified by their ULID, never by number.
- **Errors:** validation errors come back as 422, with a message for each field.

| Area | Endpoints |
| --- | --- |
| You | `GET user` |
| Reference | `GET banks`, `GET plans` |
| Businesses | `GET/POST businesses`, `GET businesses/{business}` (includes `practice`, the accounting firm, when it has one) |
| Clients | `GET/POST clients`, `DELETE clients/{client}` (password), `DELETE practice` (client side removes its firm, password) |
| Firm requests | `GET/POST clients/requests`, `POST clients/requests/{request}/resend`, `DELETE clients/requests/{request}`; owner side (not under a business): `POST link-requests/accept` (`token`, `business`), `POST link-requests/decline` (`token`) |
| Team | `members` (list, change role, remove), `invitations` (list, send, resend, cancel), `POST invitations/accept` |
| Bank accounts | `bank-accounts` (list, add, rename, remove), `POST bank-accounts/lookup` |
| Statements | `GET/POST statements` (upload as multipart: `bank_account`, `file`), `GET statements/{statement}`, `GET statements/{statement}/transactions`, `DELETE statements/{statement}` (owner). A new upload starts as `pending`; check it until it's `completed`, `needs_review` or `failed`. |
| Rows | `POST statements/{statement}/transactions` (add a missing row: `date`, `narration`, `direction`, `amount`, optional `balance`, `reference`), `PATCH transactions/{transaction}` (correct any of those), `DELETE transactions/{transaction}`. Each re-runs the balance check. `PUT transactions/{transaction}/category` (`category` or null) may return `meta.similar` (`phrase`, `direction`, `count`); `POST transactions/category` (`transactions`, up to 500, and `category`) files several. |
| Categories | `GET/POST categories` (`name`, `kind`), `PATCH categories/{category}` (`name` and/or `archived`), `DELETE categories/{category}` (409 if rows use it) |
| Suggestions | `POST statements/{statement}/suggestions` (asks the AI now, returns `suggested`; 503 if it's unreachable or switched off; 3 a minute), `POST statements/{statement}/suggestions/accept` (returns `categorised`). Rows show the AI's pick as `suggested_category`. |
| Transfers | `POST transactions/{transaction}/transfer` (`transaction`: the other half; 422 if it can't be one), `DELETE transactions/{transaction}/transfer` (unpairs both; 409 if it isn't paired). Rows show their other half as `matched_transaction` and `category_source` `matched`. |
| Money | `GET money` (optional `year`: the calendar year the financial year starts in). Returns `turnover_kobo`, `uncategorised_in_kobo`, `threshold` (null for professional services firms), `projection` (null until 3 months have statements for every account), `months` and `coverage` (per account and month: `status`, `gap`, `days_covered`, `statement`). `GET money/export` (same `year`) returns the year-end pack as an `.xlsx` file. |
| Rules | `GET/POST category-rules` (`phrase`, `direction`, `category`; returns `meta.applied`, the rows filed now), `DELETE category-rules/{rule}` |
| Activity | `GET activity` |
| Billing | `GET subscription`, `GET subscription/payments`, `POST subscription/checkout`, `/plan`, `/cancel`, `/resume`, `/card-link` |
| Webhooks | `POST /api/webhooks/paystack` (Paystack only, signature checked) |

Business endpoints are under `/api/v1/businesses/{business}/…`. Run `php artisan route:list --path=api` for the full list.

---

## 7. Tests and code checks

Run these before every commit:

```bash
php artisan test --compact                                  # the full test suite
vendor/bin/pint --dirty --format agent                      # formats changed files
vendor/bin/phpstan analyse --no-progress --memory-limit=1G  # static analysis (must pass)
```

Run one file with `php artisan test --compact tests/Feature/Services/Billing/CheckoutTest.php`, or filter by name with `--filter="grace period"`.

---

## 8. Before going live

- [ ] Put the **live** Paystack keys into the server's environment variables (never into git).
- [ ] Run `php artisan billing:sync-plans` on the server to create the live plans.
- [ ] Add the live webhook URL in Paystack's dashboard: `https://<domain>/api/webhooks/paystack`.
- [ ] Tell the app which proxy sits in front of it: add the load balancer's addresses to `trustProxies` in `bootstrap/app.php` (Laravel Cloud: `'*'`). Otherwise email verification and other signed links fail with "Invalid signature", and visitor IPs show as the proxy's.
- [ ] Run a queue worker that stays up (e.g. Supervisor or Laravel Cloud workers). Give it a timeout of at least 600 seconds (reading a long statement can take minutes) and keep `DB_QUEUE_RETRY_AFTER` above that (the default is 660).
- [ ] Put the chosen provider's key (`OPENAI_API_KEY` or `ANTHROPIC_API_KEY`) into the server's environment variables, and set `STATEMENTS_AI_DRIVER` and the model to the ones chosen from real statements.
- [ ] Say in the privacy policy that uploaded statements are sent to that AI provider to be read, and row descriptions and amounts to OpenAI for category suggestions (Nigeria Data Protection Act). Check its data-retention terms for the account.
- [ ] Add the scheduler cron entry (section 3).
- [ ] Set up real email sending and the "from" address.
- [ ] Do one real test-mode payment, renewal and cancellation end to end. The webhook payload shapes come from Paystack's spec and haven't been seen live yet.
- [ ] Have a Nigerian tax professional review the thresholds in `config/tax.php` and the TIN formats in `app/Rules/TaxId.php` (FIRS is becoming the NRS).

---

## 9. Known gaps and open questions

- **Read-only** is enforced on statement uploads (the `subscribed` middleware). Add it to the "create" routes of payments and invoices as they're built.
- **CAC numbers and TINs aren't verified**, only format-checked. Confirming they're real and belong to the business needs a paid lookup service (e.g. Dojah, Prembly, VerifyMe); best added with NRS e-invoicing.
- **Client ownership handover:** clients a firm adds are owned by the firm's owner for now.
- **Accountant plan limit:** the 10-client limit isn't enforced until that plan goes on sale.
- **Statement reading accuracy** has been tried on Zenith and FirstBank statements with `gpt-6-luna` (see section 2). Still to try: long statements, scanned ones, and more banks.
- **Added rows and running balances:** a row added by hand sorts last among rows on the same date, so if it really happened earlier that day, the balance check may flag the row after it.
- **Reading a statement again** replaces its rows, so categories and corrections made by hand are lost. Re-reading isn't offered yet; when it is, it should keep them.
- **Statement allowance for accounting firms:** a client covered by its firm has no monthly limit of its own; a firm-wide allowance comes with the Accountant plan.
- **Pay-as-you-go** per statement isn't built; uploading needs a trial or a plan for now.
- **USD accounts:** how USD amounts are stored and converted for turnover is still to decide (Week 2).
- **Uncategorised credits:** whether to show them as "possible income" in the turnover tracker is still to decide (Week 2).
