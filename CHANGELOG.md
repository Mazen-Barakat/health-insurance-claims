# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [1.3.1] - 2026-11-11

### Changed

- README: explain that CI did not run because of locked account billing, not the code, and that the same checks pass locally.

## [1.3.0] - 2026-11-11

### Added

- **Duplicate warning:** a claim with the same member, provider, treatment date and amount as an existing one is flagged on the form and on the claim page. It is never blocked.
- **Rate limits:** each client gets 300 reads and 60 changes a minute (configurable), with a 429 and `Retry-After` above that.
- **Decision log:** every approval, rejection and refused attempt is one JSON line, with the benefit before and after.
- **Production setup:** `docker-compose.prod.yml` serves the built app and API from one address, with debug off.
- **README screenshots** of each page.

## [1.2.0] - 2026-11-11

### Changed

- **Dashboard:** a greeting with the day's workload and how long the oldest claim has waited, then the claims waiting for review, oldest first. The banner and the Quick actions cards, which repeated the same links, are gone.
- **Claim page:** each figure appears once. When a claim can't be approved, one sentence says why ("It is EGP 500.00 more than the EGP 1,500.00 left on the policy"), and approving shows what will be left.
- **Wording:** plain, short sentences throughout. Labels are in sentence case, and card titles have no decorative icon tiles.
- **Structure:** pages only arrange sections, which now live in `components/`. Validation is in `src/schemas`, and `frontend/README.md` documents the folders and conventions.

## [1.1.1] - 2026-11-11

### Changed

- README: explicit **Setup and run instructions** (requirements, ports, stop/restart/reset, running the tests), **How to use the application**, **Assumptions** and **Known limitations** sections, linked from the top.

## [1.1.0] - 2026-11-11

### Changed

- **Visual refresh:** semantic colour tokens with WCAG AA text contrast, Plus Jakarta Sans as the UI font, a light sidebar, and flatter cards without coloured edge bars.
- **Tables:** every table fits its card from 768px to 1600px with no sideways scrolling.
- **Demo data:** every member now has exactly one policy for the current calendar year, as the brief states.
- **Documentation:** a shorter README, with the detail moved to `docs/ARCHITECTURE.md` and `docs/TESTING.md`.

### Fixed

- Interface copy no longer uses dashes (coverage periods read "1 Jan 2026 to 31 Dec 2026").

## [1.0.1] - 2026-11-11

### Added

- Architecture, database ERD and approval-locking sequence diagrams in the README, with interactive HTML versions and their sources in `docs/diagrams/`. Every component cites the code it represents.

## [1.0.0] - 2026-11-11

First release.

### Added

- **Coverage:** members with coverage dates, annual limit, approved and pending totals, and remaining benefit, which is always derived from approved claims and never stored.
- **Claim submission:** member, healthcare provider, treatment date and amount. Required fields, positive amounts with at most two decimals, treatment dates within coverage (both boundaries included) and not in the future. New claims are always Pending.
- **Claim review:** approve or reject pending claims. Approval needs enough remaining benefit and explains the shortfall when there isn't; rejection requires a reason; decisions are final.
- **Concurrency safety:** approvals and rejections lock the policy row (`SELECT … FOR UPDATE`) and total approved claims with a locking read, so the approved total never exceeds the annual limit, even when claims are reviewed at the same time.
- **Claims search:** search by member number, filter by status, sort, paginate, and export the filtered list to CSV.
- **Operations dashboard** with summary figures, quick actions and recent claims.
- **React UI** with remaining-benefit progress bars, a claim status timeline, loading skeletons, empty states, toasts, and responsive layouts for desktop and tablet.
- **Docker Compose stack** (MySQL 8, PHP 8.2-FPM, Nginx, Vite) with health checks, automatic migrations and idempotent demo data.
- **Tests:** 254 backend tests, including a multi-process concurrency suite against MySQL, and 39 frontend unit tests, plus a CI workflow.
