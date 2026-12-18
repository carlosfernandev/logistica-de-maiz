<?php

namespace Tests\Unit;

use Tests\TestCase;

class RedisConfigTest extends TestCase
{
    public function test_redis_queue_dispatches_after_database_commit(): void
    {
        $this->assertTrue((bool) config('queue.connections.redis.after_commit'));
        $this->assertSame('default', config('queue.connections.redis.connection'));
    }

    public function test_env_examples_declare_redis_without_hardcoded_secrets(): void
    {
        $backendEnv = file_get_contents(base_path('.env.example'));
        $this->assertIsString($backendEnv);
        $this->assertStringContainsString('QUEUE_CONNECTION=redis', $backendEnv);
        $this->assertStringContainsString('CACHE_STORE=redis', $backendEnv);
        $this->assertStringContainsString('REDIS_HOST=redis', $backendEnv);
        $this->assertStringNotContainsString('DB_PASSWORD=secret', $backendEnv);
    }
}
