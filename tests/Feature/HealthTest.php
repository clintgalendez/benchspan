<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_readiness_checks_the_schema_without_starting_a_session(): void
    {
        $this->get('/ready')->assertOk()->assertSee('ready')->assertCookieMissing(config('session.cookie'));
    }

    public function test_process_can_boot_without_a_browser_session(): void
    {
        $this->get('/up')->assertOk()->assertCookieMissing(config('session.cookie'));
    }
}
