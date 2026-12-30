<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BookingTest extends TestCase
{
    use RefreshDatabase;

    /** @var array{day:string, machine:string, start:int, hours:int} */
    private array $input;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('machines')->insert(['code' => 'A', 'name' => 'Router', 'detail' => '3-axis']);
        $this->input = ['day' => now()->addDay()->toDateString(), 'machine' => 'A', 'start' => 11, 'hours' => 2];
        $this->withCredentials()->withCookie(config('session.cookie'), Str::random(40));
    }

    public function test_overlap_rolls_back_all_hours_and_adjacent_bookings_are_independent(): void
    {
        $id = $this->postJson('/api/bookings', $this->input)->assertCreated()->json('booking');
        $this->postJson('/api/bookings', ['start' => 10] + $this->input)->assertConflict();
        $this->assertDatabaseMissing('slots', ['hour' => 10]);
        $this->postJson('/api/bookings', ['start' => 13] + $this->input)->assertCreated();
        $this->getJson('/api/schedule')->assertJsonPath('machines.0.mine.0.booking', $id);
        $this->deleteJson('/api/bookings/'.$id)->assertNoContent();
        $this->assertDatabaseCount('slots', 2);
        $this->postJson('/api/bookings', $this->input)->assertCreated();
    }

    public function test_another_session_cannot_discover_or_cancel_a_booking(): void
    {
        $id = $this->postJson('/api/bookings', $this->input)->assertCreated()->json('booking');
        $this->withCredentials()->withCookie(config('session.cookie'), Str::random(40));
        $this->getJson('/api/schedule')->assertJsonPath('machines.0.mine', [])->assertDontSee($id);
        $this->deleteJson('/api/bookings/'.$id)->assertNotFound();
        $this->assertDatabaseCount('slots', 2);
    }

    public function test_invalid_input_cannot_escape_operating_hours_or_window(): void
    {
        foreach ([
            ['machine' => 'missing'], ['day' => today()->toDateString()], ['start' => 8],
            ['start' => '9'], ['hours' => 0], ['hours' => 4], ['start' => 17],
        ] as $override) {
            $this->postJson('/api/bookings', $override + $this->input)->assertUnprocessable();
        }
        $this->assertDatabaseCount('slots', 0);
        $this->postJson('/api/bookings', ['start' => 16] + $this->input)->assertCreated();
    }

    public function test_repeated_writes_are_throttled(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/bookings', [])->assertUnprocessable();
        }

        $this->postJson('/api/bookings', $this->input)->assertTooManyRequests();
        $this->assertDatabaseCount('slots', 0);
    }
}
