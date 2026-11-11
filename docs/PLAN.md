# Implementation Plan — Health Insurance Claims System

## 1. Goal

Deliver a small application that lets an insurance operations team view member coverage, submit reimbursement claims, and search, approve, or reject those claims. The stack is Laravel (API), MySQL (storage), and React (UI), all runnable with a single `docker-compose up --build`.

## 2. Scope

### In scope

- View coverage: member name, member number, coverage dates, annual limit, remaining benefit.
- Submit a claim: member, healthcare provider, treatment date, requested amount. New claims are always Pending.
- Find and review claims: search by member number, filter by status, approve or reject pending claims. Rejection requires a reason.
- Small supporting additions: operations dashboard, benefit progress bar, claim status timeline, CSV export of the filtered claims list.

### Out of scope

As stated in the brief: payments, attachments, member registration, user accounts and authentication.

## 3. Business rules and how each is enforced

| Rule | Enforcement |
| --- | --- |
| Required fields present; amount positive with at most two decimals | Form Request validation on the API, mirrored by a Zod schema in the UI; `CHECK (amount > 0)` in the database |
| Treatment date within coverage (inclusive) and not in the future | The server resolves the member's policy covering the treatment date; no covering policy means the claim is refused |
| Submission allowed regardless of remaining benefit | No benefit check at submission |
| Approval requires sufficient benefit, with an explanation when unavailable | Checked inside the approval transaction; the claim detail endpoint also reports whether approval is currently possible and why not |
| Approved total never exceeds the annual limit, even under concurrent review | Approval runs in one transaction that takes a row lock on the policy (`SELECT ... FOR UPDATE`) before reading the approved total |
| Approval reduces the benefit exactly once | Remaining benefit is never stored; it is always `annual_limit - SUM(approved claims)`. Claim status is re-checked under lock |
| Approved and rejected claims are final | Status transition allowed only from Pending, verified under lock; violations return HTTP 409 |
| Data survives restarts | MySQL on a named Docker volume; migrations are incremental and seeding runs only on an empty database |

## 4. Architecture

### Backend (Laravel, layered)

```text
app/
  Domain/          Models, enums, value objects, repository contracts, domain exceptions
  Application/     Use cases (actions), services, DTOs
  Infrastructure/  Eloquent repositories, service providers
  Presentation/    Controllers, form requests, API resources, error rendering
```

Controllers stay thin and delegate to action classes (`SubmitClaim`, `ApproveClaim`, `RejectClaim`). Money is handled as decimal strings with `bcmath`; floats are never used for amounts.

### Database

| Table | Purpose |
| --- | --- |
| `members` | Insured people, identified by a unique member number |
| `policies` | Coverage period and annual limit for a member |
| `healthcare_providers` | Clinics and hospitals referenced by claims |
| `claims` | Reimbursement requests with status, decision timestamp, and rejection reason |

All monetary columns are `DECIMAL(12,2)`. Foreign keys are restrictive, and indexes cover the two hot paths: summing approved claims per policy and listing claims by status.

### API (`/api/v1`)

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/members`, `/members/{id}` | Coverage and remaining benefit |
| GET | `/providers` | Provider suggestions for the submission form |
| POST | `/claims` | Submit a claim |
| GET | `/claims`, `/claims/{id}` | Search, filter, sort, paginate; claim detail |
| GET | `/claims/export` | CSV of the filtered list |
| POST | `/claims/{id}/approve`, `/claims/{id}/reject` | Review decisions |
| GET | `/dashboard/stats` | Summary figures |

Errors share one JSON shape: `{ message, code, errors? }`.

### Frontend (React + TypeScript + Vite)

Tailwind CSS, React Router, TanStack Query, React Hook Form with Zod, Lucide icons. Pages: Dashboard, Members, Member Detail, Submit Claim, Claims, Claim Review.

### Docker

Services: `db` (MySQL 8), `backend` (PHP-FPM), `nginx`, `frontend` (Vite). Each has a health check. The backend entrypoint waits for the database, runs migrations, and seeds demo data on first start.

## 5. Testing

- Unit tests for the money value object, benefit calculation, coverage resolution, and each action.
- Feature tests for every endpoint, including date boundaries, amount formats, final-decision rules, and insufficient-benefit approval.
- A concurrency suite that approves competing claims from parallel processes against MySQL and asserts the approved total never exceeds the limit.
- Frontend: type checking, linting, and unit tests for validation and formatting helpers.

## 6. Delivery sequence

Work proceeds on `feature/*` branches merged into `develop`, then released to `main` through `release/v1.0.0`. Commits follow Conventional Commits.

1. Project setup: Docker, Laravel and React scaffolding
2. Database design: migrations, models, factories, seeders
3. Backend architecture: layers, contracts, providers, error handling
4. Members API
5. Claim submission API
6. Claim review API with concurrency control
7. Claim search, filtering, and export API
8. Frontend foundation: routing, layout, theme, base components
9. Members pages
10. Claim submission page
11. Claims list and review pages
12. Dashboard
13. Test completion, including the concurrency suite
14. Documentation
15. Final polish and release

## 7. Initial assumptions

- Demo data: at least three fictional members with different benefit limits, each with one policy covering one calendar year (the current year).
- One currency (EGP) throughout; approved claims are reimbursed in full.
- "Today" and "future" are evaluated in a single business timezone (Africa/Cairo).
- A member has at most one policy covering any given date.
- Healthcare providers are entered by name at submission; a new name creates a provider record.

Assumptions and known limitations will be maintained in the README as the work progresses.
