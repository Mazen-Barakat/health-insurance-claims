# API Reference

Base URL: `http://localhost:8080/api/v1` (also reachable through the UI's dev server at `http://localhost:5173/api/v1`).

Requests and responses are JSON. Send `Accept: application/json`.

## Conventions

| Type | Format | Example |
| --- | --- | --- |
| Money | String with exactly two decimals, never a JSON number | `"1250.50"` |
| Calendar day | `YYYY-MM-DD` | `"2026-03-10"` |
| Timestamp | ISO 8601, UTC | `"2026-03-12T08:30:00Z"` |
| Claim status | `pending` · `approved` · `rejected` | |

Single resources are wrapped in `data`. Lists add `links` and `meta` (pagination).

### Errors

Every error uses one envelope:

```json
{
  "message": "Text that can be shown to the user.",
  "code": "stable_machine_readable_code",
  "errors": { "field": ["Message for that field."] },
  "details": { "structured": "facts" }
}
```

`errors` and `details` are present only when relevant.

| Status | `code` | When |
| --- | --- | --- |
| 404 | `not_found` | Unknown route, member or claim |
| 405 | `method_not_allowed` | Wrong HTTP method (claims cannot be updated or deleted) |
| 409 | `claim_already_decided` | Approving or rejecting a claim that is already approved or rejected |
| 422 | `validation_failed` | Input is missing or malformed (`errors` lists each field) |
| 422 | `treatment_date_in_future` | The treatment date is after today (business timezone) |
| 422 | `treatment_not_covered` | No policy of the member covers the treatment date |
| 422 | `insufficient_benefit` | The amount exceeds the policy's remaining benefit at approval time |
| 429 | `too_many_requests` | More than the allowed requests per minute from one client (300 reads, 60 writes by default). The `Retry-After` header says how many seconds to wait |
| 500 | `server_error` | Unexpected failure; no internals are exposed unless debug mode is on |

---

## Settings and dashboard

### `GET /settings`

Business settings the client needs to present data consistently.

```json
{ "data": { "currency": "EGP", "timezone": "Africa/Cairo", "today": "2026-11-11" } }
```

`today` is the latest treatment date the API accepts.

### `GET /dashboard/stats`

```json
{
  "data": {
    "members": { "total": 7, "with_active_coverage": 6 },
    "claims": {
      "total": 29,
      "pending":  { "count": 8,  "amount": "35301.15" },
      "approved": { "count": 17, "amount": "118196.25" },
      "rejected": { "count": 4,  "amount": "3270.00" }
    },
    "recent_claims": [ /* five most recent claims, same shape as GET /claims */ ]
  }
}
```

---

## Members

### `GET /members`

All members ordered by member number, with coverage.

| Query | Description |
| --- | --- |
| `search` | Optional. Matches part of the name or member number. |

### `GET /members/{id}`

```json
{
  "data": {
    "id": 4,
    "member_number": "MBR-100004",
    "full_name": "Youssef Mansour",
    "date_of_birth": "1969-01-30",
    "email": "youssef.mansour@example.com",
    "current_policy": {
      "id": 5,
      "policy_number": "POL-2026-100004",
      "coverage_start": "2026-01-01",
      "coverage_end": "2026-12-31",
      "state": "active",
      "annual_limit": "15000.00",
      "approved_total": "13500.00",
      "pending_total": "3500.00",
      "remaining_benefit": "1500.00",
      "used_percentage": 90
    },
    "policies": [ /* every policy, newest first, same shape as current_policy */ ]
  }
}
```

- `current_policy` is the policy covering today, or `null` when the member has no active coverage.
- `remaining_benefit = annual_limit − approved_total`. Pending and rejected claims do not reduce it.
- `state` is `active`, `expired` or `upcoming` relative to today.

---

## Healthcare providers

### `GET /providers`

Known providers, alphabetically: `{ "data": [ { "id": 1, "name": "Cairo Medical Center" } ] }`.

---

## Claims

### `GET /claims`

Find claims. Results are paginated.

| Query | Values | Default |
| --- | --- | --- |
| `member_number` | Text contained in the member number, case-insensitive. Wildcards are matched literally. | — |
| `member_id` | Exact member id | — |
| `status` | `pending`, `approved`, `rejected` | all |
| `sort` | `submitted_at`, `treatment_date`, `amount`, `status`, `member_number` | `submitted_at` |
| `direction` | `asc`, `desc` | `desc` |
| `page` | ≥ 1 | 1 |
| `per_page` | 1–100 | 10 |

Each item has the claim shape shown under `GET /claims/{id}`, without the `review` block. `meta` holds `current_page`, `last_page`, `per_page`, `total`, `from` and `to`.

### `GET /claims/export`

The same filters as `GET /claims`, without paging. Streams a UTF-8 CSV (with BOM) named `claims-YYYYMMDD-HHMMSS.csv` and these columns:

`Reference, Member Number, Member Name, Policy Number, Healthcare Provider, Treatment Date, Amount, Status, Submitted At (UTC), Reviewed At (UTC), Rejection Reason`

Cells that a spreadsheet would run as a formula (starting with `=`, `+`, `-`, `@`, tab or carriage return) are prefixed with `'`.

### `GET /claims/possible-duplicates`

Existing claims that look like a claim about to be submitted: the same member, provider (ignoring case and spacing), treatment date and amount. It takes the same query fields as `POST /claims` and validates them with the same rules. The result is informational only: submission is never blocked.

`{ "data": [ /* up to 5 claims, newest first, same shape as GET /claims */ ] }`

### `POST /claims`

Submit a claim. It is always created as `pending`, and any `status` sent by the client is ignored.

```json
{
  "member_id": 1,
  "provider_name": "Cairo Medical Center",
  "treatment_date": "2026-06-01",
  "amount": "1250.50"
}
```

| Field | Rules |
| --- | --- |
| `member_id` | Required; an existing member |
| `provider_name` | Required; 2–255 characters. Reuses an existing provider when the name matches, ignoring case and spacing. |
| `treatment_date` | Required; `YYYY-MM-DD`; not after today; inside one of the member's coverage periods (both boundary days included) |
| `amount` | Required; a plain decimal number greater than 0, at most two decimal places, at most `9999999999.99` |

The remaining benefit is **not** checked on submission. Responses: **201** with the claim, or **422** (`validation_failed`, `treatment_date_in_future`, `treatment_not_covered`). Coverage and date errors also appear under `errors.treatment_date`.

Example: an empty request returns

```json
{
  "message": "The submitted information is invalid. Please review the highlighted fields.",
  "code": "validation_failed",
  "errors": {
    "member_id": ["Please select a member."],
    "provider_name": ["Please enter the healthcare provider."],
    "treatment_date": ["Please enter the treatment date."],
    "amount": ["Please enter the requested amount."]
  }
}
```

### `GET /claims/{id}`

A claim with the decisions currently available to a reviewer.

```json
{
  "data": {
    "id": 13,
    "reference": "CLM-000013",
    "status": "pending",
    "status_label": "Pending",
    "amount": "2000.00",
    "treatment_date": "2026-09-24",
    "rejection_reason": null,
    "submitted_at": "2026-09-26T14:15:00Z",
    "reviewed_at": null,
    "provider": { "id": 1, "name": "Cairo Medical Center" },
    "member": { "id": 4, "member_number": "MBR-100004", "full_name": "Youssef Mansour" },
    "policy": {
      "id": 5,
      "policy_number": "POL-2026-100004",
      "coverage_start": "2026-01-01",
      "coverage_end": "2026-12-31",
      "annual_limit": "15000.00"
    },
    "review": {
      "can_approve": false,
      "can_reject": true,
      "approval_blocked_code": "insufficient_benefit",
      "approval_blocked_reason": "Approval is unavailable: the requested amount (2,000.00) exceeds the remaining benefit (1,500.00) by 500.00.",
      "annual_limit": "15000.00",
      "approved_total": "13500.00",
      "remaining_benefit": "1500.00",
      "used_percentage": 90,
      "possible_duplicates": []
    }
  }
}
```

`possible_duplicates` lists up to five other claims with the same member, provider, treatment date and amount (`id`, `reference`, `status`, `submitted_at`). `approval_blocked_code` is `null` when approval is available, `insufficient_benefit` when the amount does not fit, or `claim_already_decided` for an approved or rejected claim.

### `POST /claims/{id}/approve`

No body. Runs in a transaction that locks the claim's policy, so simultaneous approvals can never exceed the annual limit.

- **200**: the claim with its updated `review` block (now showing the reduced `remaining_benefit`).
- **409** `claim_already_decided`.
- **422** `insufficient_benefit`:

```json
{
  "message": "Approval is unavailable: the requested amount (2,000.00) exceeds the remaining benefit (1,500.00) by 500.00.",
  "code": "insufficient_benefit",
  "details": {
    "requested_amount": "2000.00",
    "remaining_benefit": "1500.00",
    "shortfall": "500.00",
    "annual_limit": "15000.00",
    "approved_total": "13500.00"
  }
}
```

### `POST /claims/{id}/reject`

```json
{ "reason": "The requested amount exceeds the remaining annual benefit." }
```

`reason` is required, 5–1,000 characters, and is stored trimmed. Responses: **200** with the claim, **409** `claim_already_decided`, or **422** `validation_failed`. Rejection never changes the remaining benefit.
