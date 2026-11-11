# Health Insurance Claims System

An app for an insurance operations team to **view member coverage**, **submit reimbursement claims**, and **find, approve or reject** them. Laravel 12 API, MySQL 8, React 19 + TypeScript, all in Docker.

This README covers [setup and run instructions](#setup-and-run-instructions), [how to use the application](#how-to-use-the-application), [assumptions](#assumptions), [known limitations](#known-limitations) and [use of AI tools](#use-of-ai-tools).

## Setup and run instructions

### Requirements

- Docker with Docker Compose v2. Nothing else is needed on your machine: PHP, Composer, Node and MySQL all run inside the containers.
- Free ports **5173** (UI), **8080** (API) and **33060** (MySQL). To use other ports, copy `.env.example` to `.env` and change them.

### Setup and run

```bash
git clone https://github.com/Mazen-Barakat/health-insurance-claims.git
cd health-insurance-claims
docker-compose up --build
```

The first start takes 1 to 3 minutes. It builds the images, creates the database, runs the migrations and loads the demo data automatically; no `.env` file or manual step is needed. When the `frontend` service shows as healthy (`docker-compose ps`), open:

| What | URL |
| --- | --- |
| Application | <http://localhost:5173> |
| API | <http://localhost:8080/api/v1> |

### Stop, restart and reset

```bash
docker-compose down                                  # stop; your data is kept
docker-compose up                                    # start again with the same data
docker-compose down -v && docker-compose up --build  # wipe everything and reload the demo data
```

Claims and decisions are stored on a Docker volume, so they survive closing and reopening the application.

### Run the tests

```bash
docker compose exec backend php artisan test   # backend, including the concurrency tests
docker compose exec frontend npm test          # frontend
```

See [Testing](docs/TESTING.md) for the other checks and the test behind each edge case.

## How to use the application

All amounts are in **EGP**. "Today" is the business date in Africa/Cairo, shown in the sidebar.

| Page | What you can do |
| --- | --- |
| **Dashboard** | See claims waiting for review, totals by status and the latest submissions |
| **Members** | See each member's coverage dates, annual limit and remaining benefit |
| **Submit claim** | Record member, provider, treatment date and amount. A warning appears if the amount is near or above the remaining benefit |
| **Claims** | Search by member number, filter by status, sort, page through results, export to CSV |
| **Claim review** | Approve or reject a pending claim (a reason is required). If the benefit is too low, approval is disabled and the reason is shown |

### Try the example from the brief

Member **MBR-100001 (Layla Hassan)** has an untouched 10,000 limit.

1. Submit a claim for Layla for **6,000**. It is Pending, and 10,000 remains.
2. Open it and **Approve**. 4,000 remains.
3. Submit another claim for **5,000**. The form warns, but submitting is allowed.
4. Open it. **Approve** is disabled with *"exceeds the remaining benefit (4,000.00) by 1,000.00"*.
5. **Reject** it with a reason. 4,000 still remains, and neither decision can be changed.

### Demo members

Each member has one policy covering the current calendar year.

| Member | Annual limit | What to look at |
| --- | --- | --- |
| MBR-100001 Layla Hassan | 10,000 | No claims, for the example above |
| MBR-100002 Omar Farouk | 25,000 | Approved, rejected and pending claims |
| MBR-100003 Nour El-Sayed | 50,000 | Large pending claims |
| MBR-100004 Youssef Mansour | 15,000 | 1,500 left: a pending claim of exactly 1,500 (approvable) and one of 2,000 (blocked) |
| MBR-100005 Mariam Abdelrahman | 75,000 | The busiest member |
| MBR-100006 Karim Nabil | 5,000 | Limit used up, so its pending claim is blocked |
| MBR-100007 Hana Mostafa | 20,000 | A mix of approved and pending claims |

## How it works

**Architecture.** The browser talks to the Vite server, which proxies `/api` through Nginx to Laravel. Inside Laravel, thin controllers call use cases, which apply domain rules and use repositories to reach MySQL.

[![System architecture](docs/diagrams/system-architecture.png)](docs/diagrams/system-architecture.html)

**Database.** Four tables. Remaining benefit is never stored: it is always the annual limit minus approved claims, so an approval can only reduce it once.

[![Database schema](docs/diagrams/database-erd.png)](docs/diagrams/database-erd.html)

**Safe approvals.** Each approval locks the policy row before checking the benefit. Two reviewers approving at the same moment therefore take turns, and the approved total can never exceed the limit. A test races separate processes against MySQL to prove it.

[![Two simultaneous approvals on one policy](docs/diagrams/approval-locking.png)](docs/diagrams/approval-locking.html)

Click a diagram to open its interactive version. GitHub shows HTML as code, so download the file and open it in a browser.

**More detail:**

- [Architecture](docs/ARCHITECTURE.md): how each rule is enforced, the layers, database and frontend
- [API reference](docs/API.md)
- [Testing](docs/TESTING.md): how to run the tests, and the test for each edge case
- [Plan](docs/PLAN.md) and [changelog](CHANGELOG.md)

## Assumptions

- One currency (EGP). Approved claims are reimbursed in full; there are no partial approvals.
- "Today" (the latest allowed treatment date) is the calendar day in Africa/Cairo. Both currency and timezone can be configured.
- Each member has one policy for one calendar year, as the brief states. The code supports more than one policy: a claim always draws on the policy that covered its treatment date.
- Providers are entered by name. A matching name (ignoring case and spacing) reuses the existing provider.
- A rejection reason must be 5 to 1,000 characters.
- Members and policies come from the demo data, because member registration is out of scope.

## Known limitations

- **No login or permissions**, because user accounts are out of scope. Anyone with the URL can approve claims, and the reviewer's identity is not recorded (the decision time is).
- **Development setup.** The frontend runs on the Vite dev server and Laravel runs in debug mode. A production setup would serve a static build with debug off.
- **Overlapping policies are not blocked in the database.** That doesn't matter while policies come only from the seed data.
- **Desktop and tablet only.** The layout works on phones but isn't optimised for them, and the interface is English only.
- **CI.** A GitHub Actions workflow is included and every step passes locally. GitHub would not start it on this private repository at the time of writing.

## Use of AI tools

This project was built with an AI coding assistant (Claude Code). It drafted the plan, code, tests and documentation, and every part was checked:

- **Tests for every rule and edge case,** run after each change: 254 backend tests against real MySQL and 39 frontend tests.
- **The concurrency protection was tested by breaking it.** Without the locks, ten competing approvals all succeeded, putting 30,000 against a 10,000 limit and failing the test. With the locks, the test passes.
- **The example flow was run end to end in a real browser,** on a fresh clone started with `docker-compose up --build`, and the stack was restarted to confirm the data persists.
- **Every page was reviewed in screenshots** at desktop and tablet widths. This led to fixes such as removing sideways scrolling in tables.
- **The diagrams were generated from the code.** They were made with Archify: every box cites the source lines it represents, and those citations were checked automatically.

The design choices above, especially the computed benefit and the policy-row locking, were reviewed and are understood by the author.
