<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Support\TestDatabaseGuard;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $default = $app['config']->get('database.default');
        TestDatabaseGuard::assertSafe($app['config']->get('database.connections.'.$default, []), $app->environment(), getenv('PHARMANET_TEST_MYSQL') === '1');
        $app['config']->set(['mail.default' => 'array', 'queue.default' => 'sync', 'cache.default' => 'array', 'session.driver' => 'array', 'broadcasting.default' => 'null']);

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }
}
