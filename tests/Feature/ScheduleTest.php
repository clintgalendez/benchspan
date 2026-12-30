<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_is_repeatable_and_only_public_availability_is_visible(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 28));
        $this->seed();
        $this->seed();

        $this->getJson('/api/schedule')->assertOk()
            ->assertJsonPath('day', '2026-12-29')
            ->assertJsonCount(5, 'machines')
            ->assertJsonPath('machines.0.name', '3D printer')
            ->assertJsonPath('machines.0.busy', [11, 12, 13, 16, 17])
            ->assertJsonMissingPath('machines.0.owner')
            ->assertJsonMissingPath('machines.0.booking');

        DB::table('slots')->delete();
        $this->getJson('/api/schedule?day=2027-01-04')->assertOk()
            ->assertJsonPath('machines.0.busy', []);
    }

    public function test_out_of_range_and_malformed_days_are_rejected(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 28));

        foreach (['2026-12-28', '2027-01-05', 'tomorrow', ''] as $day) {
            $this->getJson('/api/schedule?day='.$day)->assertUnprocessable()->assertJsonValidationErrors('day');
        }
    }
}
