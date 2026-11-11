# Testing

## Running the tests

```bash
# Backend: everything, including the multi-process concurrency suite (about a minute)
docker compose exec backend php artisan test

# Backend without the concurrency suite
docker compose exec backend php artisan test --exclude-group=concurrency

# Backend code style
docker compose exec backend ./vendor/bin/pint --test

# Frontend
docker compose exec frontend npm test
docker compose exec frontend npm run typecheck
docker compose exec frontend npm run lint
docker compose exec frontend npm run format:check
```

Backend tests use a separate `claims_test` MySQL database (created by `docker/mysql/init.sql`), never the application data. MySQL is used rather than SQLite so row locks and CHECK constraints are really exercised, and `tests/TestCase.php` refuses to run against any database whose name does not end in `_test`. `.github/workflows/ci.yml` runs all of the above on every push.

## What is covered

- **Unit tests** for every use case and domain rule, with test doubles (`tests/Unit`).
- **Feature tests** for every API endpoint (`tests/Feature`).
- **Integration tests** for the repositories against MySQL (`tests/Feature/Repositories`).
- **A concurrency suite** that races separate PHP processes against one policy (`tests/Feature/ConcurrentReviewTest.php`).
- **Frontend unit tests** for money arithmetic, formatting and the claim form's validation.

## Edge cases from the brief

| Edge case | Expected | Test |
| --- | --- | --- |
| Two reviewers approve at the same time, exceeding the limit | Only what fits is approved | `ConcurrentReviewTest::test_simultaneous_approvals_never_exceed_the_annual_limit` |
| Multiple approvals in rapid succession | Stop at the limit | `ClaimReviewTest::test_approvals_made_in_rapid_succession_stop_at_the_limit` |
| Same claim approved simultaneously | Benefit reduced once | `ConcurrentReviewTest::test_approving_the_same_claim_simultaneously_reduces_the_benefit_exactly_once` |
| Treatment on the policy start or end date | Valid | `ClaimSubmissionTest::test_treatment_on_the_first_day_of_coverage_is_accepted`, `…_last_day_…` |
| One day before the start or after the end | Rejected | `ClaimSubmissionTest::test_treatment_one_day_before_coverage_starts_is_rejected`, `…_after_coverage_ends_…` |
| Treatment in the future, or today | Rejected, valid | `ClaimSubmissionTest::test_treatment_tomorrow_is_rejected`, `…_today_is_accepted`, `…_judged_in_the_business_timezone` |
| Negative, zero, more than 2 decimals, extremely large | Rejected | `ClaimSubmissionTest::test_an_invalid_amount_is_rejected`, `MonetaryAmountTest` |
| Exactly 2 decimals | Valid and stored exactly | `ClaimSubmissionTest::test_a_valid_amount_is_stored_exactly` |
| Approve an approved or rejected claim | 409 | `ClaimReviewTest::test_an_approved_claim_cannot_be_approved_again`, `…_a_rejected_claim_cannot_be_approved` |
| Reject an approved or rejected claim | 409 | `ClaimReviewTest::test_an_approved_claim_cannot_be_rejected`, `…_a_rejected_claim_cannot_be_rejected_again` |
| Rejection without a reason | 422 | `ClaimReviewTest::test_rejection_requires_a_reason` |
| Amount above the remaining benefit on submission | Allowed | `ClaimSubmissionTest::test_a_claim_larger_than_the_remaining_benefit_can_still_be_submitted` |
| Amount above the remaining benefit on approval | Blocked with an explanation | `ClaimReviewTest::test_a_claim_one_cent_over_the_remaining_benefit_is_blocked_with_an_explanation` |
| Amount exactly equal to the remaining benefit | Approved | `ClaimReviewTest::test_a_claim_exactly_equal_to_the_remaining_benefit_is_approved` |
| Missing fields, empty strings | Clear errors | `ClaimSubmissionTest::test_all_fields_are_required`, `…_empty_and_blank_strings_count_as_missing` |
| Member with no covering policy | Cannot claim for that date | `ClaimSubmissionTest::test_a_member_without_any_policy_cannot_submit_a_claim`, `…_whose_only_policy_has_expired_…` |
| Same member, provider, date and amount as an existing claim | Warned, still allowed | `PossibleDuplicateClaimsTest` |
| Too many requests from one client | 429 with `Retry-After`, per client | `RateLimitingTest` |
| Every decision is logged once, refusals as warnings | One JSON entry per outcome | `DecisionLoggingTest`, `ChannelDecisionLogTest` |
| The brief's example flow, end to end | 10,000, then 4,000 | `ClaimReviewTest::test_the_example_flow_from_the_brief` |
