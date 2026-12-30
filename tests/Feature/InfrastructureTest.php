<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class InfrastructureTest extends TestCase
{
    public function test_mysql_and_redis_are_reachable_in_integration_mode(): void
    {
        if (getenv('SERVICE_CHECKS') !== '1') {
            self::markTestSkipped('Set SERVICE_CHECKS=1 with MySQL and Redis running.');
        }

        self::assertSame('mysql', DB::connection()->getDriverName());
        self::assertSame(1, (int) DB::scalar('select 1'));

        $key = 'probe:'.Str::uuid();
        $cache = Cache::store('redis');
        $cache->put($key, 'online', 10);
        self::assertSame('online', $cache->pull($key));
        self::assertNull($cache->get($key));
    }
}
