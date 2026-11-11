<?php

namespace Tests\Support;

use App\Application\Contracts\TransactionManager;

/**
 * Transaction manager that simply runs the callback, for unit tests that do
 * not use a database. It records how many units of work were started.
 */
final class ImmediateTransactionManager implements TransactionManager
{
    /**
     * Number of times run() was called.
     */
    public int $runs = 0;

    /**
     * {@inheritDoc}
     */
    public function run(callable $callback): mixed
    {
        $this->runs++;

        return $callback();
    }
}
