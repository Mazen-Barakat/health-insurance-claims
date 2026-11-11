<?php

namespace Tests\Unit\Application;

use App\Application\DTOs\ClaimReview;
use App\Application\Services\ClaimReviewService;
use App\Application\Services\DuplicateClaimFinder;
use App\Domain\Claims\Contracts\ClaimRepository;
use App\Domain\Claims\Enums\ClaimStatus;
use App\Domain\Claims\Exceptions\ClaimAlreadyDecidedException;
use App\Domain\Claims\Exceptions\InsufficientBenefitException;
use App\Domain\Claims\Models\Claim;
use App\Domain\Claims\Services\ApprovalPolicy;
use App\Domain\Policies\Contracts\PolicyRepository;
use App\Domain\Policies\Models\Policy;
use App\Domain\Policies\ValueObjects\BenefitSummary;
use App\Domain\Providers\Models\HealthcareProvider;
use App\Domain\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

/**
 * The reviewer's view of a claim: which decisions are available and why.
 */
class ClaimReviewServiceTest extends TestCase
{
    public function test_a_pending_claim_within_benefit_can_be_approved_or_rejected(): void
    {
        $review = $this->review($this->claim('4000.00'), limit: '10000', approved: '6000');

        $this->assertTrue($review->canApprove());
        $this->assertTrue($review->canReject());
        $this->assertNull($review->approvalObstacle);
        $this->assertSame('4000.00', $review->benefit->remaining()->toString());
    }

    public function test_a_pending_claim_over_benefit_can_only_be_rejected(): void
    {
        $review = $this->review($this->claim('5000.00'), limit: '10000', approved: '6000');

        $this->assertFalse($review->canApprove());
        $this->assertTrue($review->canReject());
        $this->assertInstanceOf(InsufficientBenefitException::class, $review->approvalObstacle);
    }

    public function test_a_decided_claim_offers_no_decision(): void
    {
        $claim = $this->claim('100.00');
        $claim->status = ClaimStatus::Approved;

        $review = $this->review($claim, limit: '10000', approved: '100');

        $this->assertFalse($review->canApprove());
        $this->assertFalse($review->canReject());
        $this->assertInstanceOf(ClaimAlreadyDecidedException::class, $review->approvalObstacle);
    }

    public function test_it_loads_the_claim_by_id(): void
    {
        $claim = $this->claim('100.00');

        $claims = Mockery::mock(ClaimRepository::class);
        $claims->shouldReceive('getById')->once()->with(42)->andReturn($claim);
        $claims->shouldReceive('findPossibleDuplicates')->andReturn(new Collection);
        $policies = Mockery::mock(PolicyRepository::class);
        $policies->shouldReceive('benefitSummary')->once()->with($claim->policy)
            ->andReturn(new BenefitSummary(Money::of('500'), Money::zero(), Money::of('100')));

        $review = $this->service($claims, $policies)->get(42);

        $this->assertSame($claim, $review->claim);
        $this->assertTrue($review->canApprove());
    }

    public function test_it_lists_possible_duplicates_without_affecting_the_decision(): void
    {
        $claim = $this->claim('100.00');
        $twin = new Claim(['amount' => '100.00']);

        $claims = Mockery::mock(ClaimRepository::class);
        $claims->shouldReceive('findPossibleDuplicates')->once()
            ->with(9, 'Cairo Medical Center', Mockery::any(), Mockery::on(fn (Money $amount) => $amount->toString() === '100.00'), 42, 5)
            ->andReturn(new Collection([$twin]));
        $policies = Mockery::mock(PolicyRepository::class);
        $policies->shouldReceive('benefitSummary')->once()
            ->andReturn(new BenefitSummary(Money::of('500'), Money::zero(), Money::of('100')));

        $review = $this->service($claims, $policies)->describe($claim);

        $this->assertSame([$twin], $review->possibleDuplicates->all());
        $this->assertTrue($review->canApprove(), 'A possible duplicate must not block approval.');
    }

    /**
     * The service with the given repositories and the real rules.
     */
    private function service(ClaimRepository $claims, PolicyRepository $policies): ClaimReviewService
    {
        return new ClaimReviewService($claims, $policies, new ApprovalPolicy, new DuplicateClaimFinder($claims));
    }

    /**
     * Describe a claim against a policy with the given benefit position.
     */
    private function review(Claim $claim, string $limit, string $approved): ClaimReview
    {
        $policies = Mockery::mock(PolicyRepository::class);
        $policies->shouldReceive('benefitSummary')->once()
            ->andReturn(new BenefitSummary(Money::of($limit), Money::of($approved), Money::zero()));

        $claims = Mockery::mock(ClaimRepository::class);
        $claims->shouldReceive('findPossibleDuplicates')->andReturn(new Collection);

        return $this->service($claims, $policies)->describe($claim);
    }

    /**
     * A pending claim with its policy relation loaded.
     */
    private function claim(string $amount): Claim
    {
        $claim = new Claim(['amount' => $amount, 'treatment_date' => '2026-06-01']);
        $claim->id = 42;
        $claim->setRelation('policy', new Policy(['member_id' => 9]));
        $claim->setRelation('provider', new HealthcareProvider(['name' => 'Cairo Medical Center']));

        return $claim;
    }
}
