<?php

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\TransactionManager;
use Illuminate\Database\ConnectionInterface;

/**
 * Transaction manager backed by the application's database connection.
 */
final class DatabaseTransactionManager implements TransactionManager
{
    /**
     * Times a transaction is retried when the database reports a deadlock.
     */
    private const ATTEMPTS = 3;

    /**
     * @param  ConnectionInterface  $connection  Connection the transaction runs on.
     */
    public function __construct(private readonly ConnectionInterface $connection) {}

    /**
     * {@inheritDoc}
     */
    public function run(callable $callback): mixed
    {
        return $this->connection->transaction(fn () => $callback(), self::ATTEMPTS);
    }
}
