<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class HealthTest extends TestCase
{
    public function test_process_can_boot_without_a_browser_session(): void
    {
        $this->get('/up')->assertOk()->assertCookieMissing(config('session.cookie'));
    }
}
