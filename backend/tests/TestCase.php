<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

/**
 * Base class for tests that boot the application.
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * Boot the application and verify the suite is isolated from real data.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) config('database.connections.'.config('database.default').'.database');

        // Feature tests rebuild the schema. Refuse to run against anything
        // that is not explicitly a test database.
        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                sprintf('Tests must run against a "*_test" database, but "%s" is configured.', $database)
            );
        }
    }
}
