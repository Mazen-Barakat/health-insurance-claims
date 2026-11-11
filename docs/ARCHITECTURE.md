# Architecture

How the system is built and how each business rule is enforced. For running and using the app, see the [README](../README.md). The diagrams link to interactive versions in [`diagrams/`](diagrams/).

## System overview

A request travels from the browser through the Vite dev server (which proxies `/api`) and Nginx into the Laravel container, then down through four layers to MySQL.

[![System architecture](diagrams/system-architecture.png)](diagrams/system-architecture.html)

## How the business rules are enforced

| Rule from the brief | Where it is enforced |
| --- | --- |
| Required information present | `SubmitClaimRequest` and `RejectClaimRequest` (blank strings count as missing), mirrored in the UI's Zod schema |
| Amount positive, at most two decimals | The `MonetaryAmount` rule checks the **text**, so `100.005` is refused rather than rounded. Backed by `CHECK (amount > 0)` and a `DECIMAL(12,2)` column |
| Treatment within coverage, both boundaries included | `SubmitClaim` finds the member's policy where `coverage_start <= date <= coverage_end`. No covering policy returns 422 `treatment_not_covered` |
| Treatment not in the future | `SubmitClaim` compares with today in the business timezone and returns 422 `treatment_date_in_future` |
| Submission allowed regardless of remaining benefit | `SubmitClaim` never reads the benefit (a unit test asserts this) |
| Approval needs enough benefit, and explains why not | `ApprovalPolicy` is the single rule behind both the approve action and the claim detail's `review.can_approve` / `review.approval_blocked_reason` |
| Approval reduces the benefit exactly once | Remaining benefit is **never stored**. It is always `annual_limit - SUM(approved claims)`, so there is no counter to update twice, and the claim's status is re-checked under a lock |
| Approved total never exceeds the limit, even with simultaneous reviews | Policy-row locking, described below |
| Approved and rejected claims are final | `Claim::approve()` and `reject()` refuse non-pending claims (409 `claim_already_decided`). CHECK constraints tie `reviewed_at` and `rejection_reason` to the status, and no update or delete endpoints exist |
| Data survives closing and reopening | MySQL on a named Docker volume, with seeding that only runs on an empty database |

## Concurrency

`ApproveClaim` and `RejectClaim` each run in one database transaction:

```text
BEGIN
  SELECT ... FROM policies WHERE id = :policy FOR UPDATE    -- one lock per benefit pool
  SELECT ... FROM claims   WHERE id = :claim  FOR UPDATE    -- re-read the status
  SELECT SUM(amount) ... WHERE policy_id = :policy AND status = 'approved' FOR UPDATE
  -- decide: still pending? amount <= limit - approved?
  UPDATE claims SET status = 'approved', reviewed_at = NOW() ...
COMMIT
```

- **Same policy, one at a time.** Reviews of claims on the same policy queue on the policy row lock. Claims on different policies never wait for each other.
- **The total is a locking read.** Under MySQL's default REPEATABLE READ isolation, a plain `SELECT` would answer from the transaction's snapshot and could miss an approval that committed while it waited. `FOR UPDATE` reads the latest committed rows.
- **No deadlocks.** Both actions take locks in the same order (policy, then claim). Laravel's transaction retry covers any deadlock that happens anyway.

The diagram shows two reviewers approving claims on one policy at the same moment (illustrative amounts: a 10,000 limit with 4,000 already approved). B waits for the lock, then sees A's committed approval and is refused.

[![Two simultaneous approvals on one policy](diagrams/approval-locking.png)](diagrams/approval-locking.html)

`tests/Feature/ConcurrentReviewTest.php` runs this race with separate PHP processes, each with its own MySQL connection. Ten reviewers approving ten 3,000 claims against a 10,000 limit end with exactly three approved. With the locks removed, the same test approves all ten, so it catches the race it is meant to prevent.

## Safeguards

| Safeguard | How it works | Where |
| --- | --- | --- |
| Possible duplicates | Same member, provider (ignoring case and spaces), treatment date and amount. Shown on the form and the claim page; never blocks | `DuplicateClaimFinder`, `GET /claims/possible-duplicates` |
| Rate limits | Per client IP: 300 reads and 60 writes a minute (configurable). Nginx and the Vite proxy forward the real client address; Laravel trusts it only from private networks. Over the limit: 429 with `Retry-After` | `AppServiceProvider`, `routes/api.php` |
| Decision log | One JSON line per approval, rejection or refusal, with the benefit before and after. Written after the transaction commits | `DecisionLog` contract, `ChannelDecisionLog`, `decisions` log channel |

**Why there is no server cache:** the remaining benefit must always be exact, and a cached value could be stale exactly when two people decide. Every query here is small and indexed. If traffic grew, the first steps would be more PHP-FPM workers and a read replica for lists; a short cache would only suit data that may be a little stale, such as the provider list.

## Production setup

`docker-compose.prod.yml` runs one Nginx container that serves the built React app and passes `/api` to PHP-FPM. Debug is off, dev dependencies and tests are left out, config and routes are cached, and OPcache skips file checks. Built assets are gzipped and cached for a year.

## Backend layers

```text
backend/app/
├── Domain/           Claim, Member, Policy models; ClaimStatus; ApprovalPolicy; Money; domain exceptions; repository contracts
├── Application/      Use cases (SubmitClaim, ApproveClaim, RejectClaim), read services, DTOs, TransactionManager and BusinessCalendar contracts
├── Infrastructure/   Eloquent repositories (locking, totals, search), container bindings
└── Presentation/     Thin controllers, Form Requests, API Resources, one JSON error envelope
```

An approval flows `ClaimReviewController` → `ApproveClaim` (transaction, locks, `ApprovalPolicy`, `Claim::approve()`) → `ClaimReviewResource`. A refusal is a `DomainException` that carries its own HTTP status and code, and `ApiExceptionRenderer` turns it into JSON, so controllers contain no business rules.

Decisions worth noting:

- **Eloquent models live in the Domain layer.** Laravel models are already rich domain objects; duplicating them as pure entities plus mappers would add code without adding safety at this size. Use cases depend on repository interfaces, so they are unit-tested with test doubles.
- **Money is never a float.** `Money` uses `bcmath` on decimal strings, the API sends amounts as strings (`"1250.50"`), and the UI compares amounts in whole cents.
- **Validation is split by concern.** Form Requests check the shape of input; use cases check rules that need stored data or the clock. Field-related business errors still come back under `errors.<field>`.
- **Time is injected.** `BusinessCalendar` supplies today in the business timezone, so date rules are deterministic in tests.

## Database

[![Database schema](diagrams/database-erd.png)](diagrams/database-erd.html)

- **3NF.** A claim references its policy, not its member, because the member is reached through the policy. Remaining benefit and claim references (`CLM-000042`, from the id) are computed, not stored.
- **Foreign keys are RESTRICT on delete**, so a member, policy or provider with claims cannot disappear. Claims have no soft delete: financial records are never removed.
- **Indexes match the queries:** (`policy_id`, `status`) for the approved total, (`status`, `created_at`) for the default list.
- **CHECK constraints** are a last line of defence for positive amounts, reasons on rejections only, and `reviewed_at` set exactly when a claim is decided.

## API

Base URL `http://localhost:8080/api/v1`. The full reference with request rules and examples is in [API.md](API.md). Every error has the same shape: `{ "message", "code", "errors"?, "details"? }`.

## Frontend

React 19, TypeScript and Vite, with Tailwind CSS, TanStack Query, React Router, React Hook Form with Zod, Lucide icons and sonner toasts. The folder structure and coding conventions are in [frontend/README.md](../frontend/README.md).

- **Design tokens.** Colours come from semantic scales in `tailwind.config.ts` (`ink`, `brand`, `success`, `warning`, `danger`); components never use raw palette classes. Text colour pairs meet WCAG AA contrast. The UI font is Plus Jakarta Sans, with tabular figures for amounts and dates.
- **Server state** lives in TanStack Query. After a decision, claims, members and the dashboard refresh, and data refetches when the window regains focus so a reviewer sees colleagues' decisions.
- **Filters live in the URL** (`/claims?status=pending&sort=amount`), so a view can be bookmarked and the back button works.
- **Accessibility:** semantic tables with `aria-sort`, labelled controls with linked hints and errors, a skip link, focus-trapped dialogs, visible focus rings, reduced-motion support, and statuses shown with an icon and a label as well as colour.
- **Responsive without sideways scrolling.** On desktop and tablet the tables fit their cards: secondary details stack under the claim reference instead of adding columns.
