<?php

namespace App\Application\Contracts;

/**
 * Runs a unit of work atomically.
 *
 * Use cases depend on this abstraction instead of the database facade, which
 * keeps them independent of the persistence mechanism and easy to unit test.
 */
interface TransactionManager
{
    /**
     * Execute the callback inside a transaction. The transaction commits when
     * the callback returns and rolls back when it throws.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function run(callable $callback): mixed;
}
