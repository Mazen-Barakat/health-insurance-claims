# Health Insurance Claims System

An app for an insurance operations team to **check member coverage**, **submit claims**, and **approve or reject** them. Built with Laravel 12, MySQL 8 and React 19, and runs in Docker.

![Dashboard](docs/screenshots/dashboard.png)

**In this README:** [setup and run](#setup-and-run-instructions) · [how to use it](#how-to-use-the-application) · [safeguards](#safeguards) · [how it works](#how-it-works) · [assumptions](#assumptions) · [known limitations](#known-limitations) · [how AI was used](#how-ai-was-used)

## Setup and run instructions

You only need **Docker** with Compose v2. Everything else runs inside the containers.

```bash
git clone https://github.com/Mazen-Barakat/health-insurance-claims.git
cd health-insurance-claims
docker-compose up --build
```

Open **<http://localhost:5173>** when `docker-compose ps` shows the `frontend` service as healthy (1 to 3 minutes the first time).

- **First start:** the database, tables and demo data are created automatically. No `.env` file is needed.
- **Your data is kept:** claims and decisions stay saved when you stop and start again.

| Task | Command |
| --- | --- |
| Stop (keeps data) | `docker-compose down` |
| Start again | `docker-compose up` |
| Reset to the demo data | `docker-compose down -v && docker-compose up --build` |
| Run the backend tests | `docker compose exec backend php artisan test` |
| Run the frontend tests | `docker compose exec frontend npm test` |

**Production-style setup** (static build, debug off, one address):

```bash
docker-compose -f docker-compose.prod.yml up --build -d
```

Then open **<http://localhost:8000>**. It uses its own database, separate from the one above.

## How to use the application

All amounts are in **EGP**.

**Members.** Each member's coverage dates, annual limit and remaining benefit.

![Members](docs/screenshots/members.png)

**Submit a claim.** Choose the member, provider, treatment date and amount. A warning appears if the amount is more than the benefit left, but you can still submit.

![Submit a claim](docs/screenshots/submit.png)

**Claims.** Search by member number, filter by status, sort, and export to CSV.

![Claims list](docs/screenshots/claims.png)

**Review a claim.** Approve or reject. If there isn't enough benefit, Approve is turned off and the reason is shown. Rejecting needs a reason. Decisions can't be changed.

![Claim that can't be approved](docs/screenshots/claim-blocked.png)

### Try the example from the brief

Use **MBR-100001 (Layla Hassan)**, who has a 10,000 limit and no claims.

1. Submit a claim for **6,000**. It is Pending, and 10,000 is still left.
2. Approve it. **4,000** is left.
3. Submit a claim for **5,000**. You get a warning, but it is saved.
4. Open it. Approve is off: *"It is EGP 1,000.00 more than the EGP 4,000.00 left."*
5. Reject it with a reason. **4,000** is still left.

### Demo members

Every member has one policy for the current year.

| Member | Limit | What to look at |
| --- | --- | --- |
| MBR-100001 Layla Hassan | 10,000 | No claims. Use it for the example above |
| MBR-100002 Omar Farouk | 25,000 | Approved, rejected and pending claims |
| MBR-100003 Nour El-Sayed | 50,000 | Large pending claims |
| MBR-100004 Youssef Mansour | 15,000 | 1,500 left: one claim fits exactly, one is too big |
| MBR-100005 Mariam Abdelrahman | 75,000 | The most claims |
| MBR-100006 Karim Nabil | 5,000 | Limit used up |
| MBR-100007 Hana Mostafa | 20,000 | Approved and pending claims |

## Safeguards

| Safeguard | What it does |
| --- | --- |
| **Safe approvals** | Two people approving at the same moment take turns, so the limit can never be exceeded |
| **Duplicate warning** | Warns when a claim has the same member, provider, date and amount as an existing one. It warns but never blocks |
| **Rate limits** | Each client can make 300 reads and 60 changes per minute. Above that, the API asks it to wait |
| **Decision log** | Every approval, rejection and refused attempt is written as one JSON line (see below) |

To read the decision log:

```bash
docker compose exec backend sh -c "tail -f storage/logs/decisions-*.log"
```

## How it works

**Architecture.** The browser talks to the API through Nginx. Laravel keeps the business rules in the middle, apart from HTTP and the database.

[![System architecture](docs/diagrams/system-architecture.png)](docs/diagrams/system-architecture.html)

**Database.** Four tables. The remaining benefit is never stored: it is always the limit minus approved claims.

[![Database schema](docs/diagrams/database-erd.png)](docs/diagrams/database-erd.html)

**Safe approvals.** An approval locks the policy row first, so a second reviewer waits, then sees the updated total.

[![Two approvals at the same time](docs/diagrams/approval-locking.png)](docs/diagrams/approval-locking.html)

**More detail:** [Architecture](docs/ARCHITECTURE.md) · [API](docs/API.md) · [Testing](docs/TESTING.md) · [Frontend guide](frontend/README.md) · [Changelog](CHANGELOG.md)

## Assumptions

- One currency (EGP). Approved claims are paid in full; there are no partial approvals.
- "Today" means today in Cairo. A treatment date can't be after it.
- Each member has one policy for one calendar year, as the brief says. A claim uses the policy that covered its treatment date.
- A provider is matched by name, ignoring capital letters and spaces.
- A rejection reason must be 5 to 1,000 characters.
- Members and policies come from the demo data, because registration is out of scope.

## Known limitations

- **No login,** because user accounts are out of scope. Anyone with the link can approve, and the log can't record who decided.
- **Rate limits count per IP address.** People behind one office network share the limit.
- **Overlapping policies aren't blocked by the database.** Only the demo data creates policies.
- **Desktop and tablet only.** Phones work but aren't optimised. English only.
- **CI.** A GitHub Actions workflow is included (`.github/workflows/ci.yml`). GitHub didn't run it because billing on my account is locked ("Your account's billing is currently locked"), not because of the code. The same checks pass locally: 274 backend tests and 44 frontend tests.

## How AI was used

I worked with an AI coding assistant (Claude Code). **I planned and reviewed; the AI wrote and checked.**

- **I planned.** I wrote a detailed brief: the requirements, the architecture, the coding standards and the Git workflow.
- **The AI built it,** step by step on separate branches, with tests for each step.
- **I reviewed every result and asked for changes.** For example: remove sideways scrolling in tables, make the README simpler, check the work against the task PDF, and review the UI for everyday users.
- **My reviews found real problems.** The PDF check showed that the demo data didn't match "one policy per member", and it was fixed. The UI review removed repeated figures and wording that sounded robotic.
- **Nothing was taken on trust.** There are 274 backend tests against real MySQL and 44 frontend tests. The concurrency test was proven by removing the locks and watching it fail. The example flow was run in a real browser on a fresh install, in both setups.
- **I understand the design** and can explain it: the computed remaining benefit, the policy-row lock, and the layered backend.
