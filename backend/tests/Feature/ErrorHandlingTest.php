<?php

namespace Tests\Feature;

use App\Domain\Shared\Exceptions\DomainException;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Every failure is answered with the same JSON error envelope.
 */
class ErrorHandlingTest extends TestCase
{
    public function test_unknown_routes_return_a_json_not_found_error(): void
    {
        $this->get('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertExactJson([
                'message' => 'The requested resource was not found.',
                'code' => 'not_found',
            ]);
    }

    public function test_unsupported_methods_return_a_json_error(): void
    {
        $this->deleteJson('/api/v1/settings')
            ->assertStatus(405)
            ->assertJsonPath('code', 'method_not_allowed');
    }

    public function test_domain_exceptions_are_rendered_with_their_code_status_and_details(): void
    {
        Route::get('/api/v1/_test/domain-error', function (): never {
            throw new class('The rule was broken.') extends DomainException
            {
                public function errorCode(): string
                {
                    return 'rule_broken';
                }

                public function httpStatus(): int
                {
                    return 409;
                }

                public function details(): array
                {
                    return ['limit' => '10.00'];
                }
            };
        });

        $this->getJson('/api/v1/_test/domain-error')
            ->assertStatus(409)
            ->assertExactJson([
                'message' => 'The rule was broken.',
                'code' => 'rule_broken',
                'details' => ['limit' => '10.00'],
            ]);
    }

    public function test_unexpected_errors_hide_internals_outside_debug_mode(): void
    {
        config(['app.debug' => false]);

        Route::get('/api/v1/_test/crash', function (): never {
            throw new RuntimeException('database password is hunter2');
        });

        $this->getJson('/api/v1/_test/crash')
            ->assertStatus(500)
            ->assertExactJson([
                'message' => 'An unexpected error occurred. Please try again.',
                'code' => 'server_error',
            ]);
    }
}
