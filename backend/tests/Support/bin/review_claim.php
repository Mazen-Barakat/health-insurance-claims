<?php

/**
 * Test helper: decide one claim in a separate PHP process.
 *
 * The concurrency suite starts several of these at once to imitate reviewers
 * acting at the same moment, each with its own database connection.
 *
 * Usage: php review_claim.php <approve|reject> <claim-id> <start-at-unix-time>
 *
 * Every process sleeps until the shared start time so that all of them issue
 * their decision together. The outcome is printed as one line of JSON.
 */

use App\Application\Actions\ApproveClaim;
use App\Application\Actions\RejectClaim;
use App\Domain\Shared\Exceptions\DomainException;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../vendor/autoload.php';

[, $action, $claimId, $startAt] = $argv + [null, null, null, null];

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.'.config('database.default').'.database');

if (! str_ends_with($database, '_test')) {
    fwrite(STDERR, "Refusing to run against non-test database \"{$database}\".\n");
    exit(2);
}

// Open the connection before the barrier so only the decision itself races.
$app['db']->connection()->getPdo();

$delay = (float) $startAt - microtime(true);
if ($delay > 0) {
    usleep((int) ($delay * 1_000_000));
}

try {
    $claim = match ($action) {
        'approve' => $app->make(ApproveClaim::class)->execute((int) $claimId),
        'reject' => $app->make(RejectClaim::class)->execute((int) $claimId, 'Rejected by a concurrent reviewer.'),
        default => throw new InvalidArgumentException("Unknown action \"{$action}\"."),
    };

    echo json_encode(['outcome' => $claim->status->value, 'code' => null]), PHP_EOL;
} catch (DomainException $exception) {
    echo json_encode(['outcome' => 'refused', 'code' => $exception->errorCode()]), PHP_EOL;
} catch (Throwable $exception) {
    echo json_encode(['outcome' => 'error', 'code' => $exception::class.': '.$exception->getMessage()]), PHP_EOL;
    exit(1);
}
