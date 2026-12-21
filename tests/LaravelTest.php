<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\Ghala;
use Ghala\Laravel\GhalaServiceProvider;
use PHPUnit\Framework\TestCase;

final class LaravelTest extends TestCase
{
    private function app(array $config): \Illuminate\Container\Container
    {
        $app = new \Illuminate\Container\Container();
        $app->instance('config', new \Illuminate\Config\Repository($config));

        return $app;
    }

    protected function setUp(): void
    {
        if (!class_exists(\Illuminate\Support\ServiceProvider::class)) {
            $this->markTestSkipped('illuminate/support is not installed.');
        }
    }

    public function testTheProviderBuildsTheClientFromConfig(): void
    {
        $app = $this->app(['ghala' => ['key' => 'ghala_test_cfg_secret', 'base_url' => 'https://example.test']]);
        (new GhalaServiceProvider($app))->register();

        $client = $app->make(Ghala::class);
        $this->assertSame('https://example.test', $client->baseUrl());
        $this->assertTrue($client->isTestKey());
        $this->assertSame($client, $app->make('ghala'));
        $this->assertSame($client, $app->make(Ghala::class));
    }

    public function testAKeyKeptInServicesWorksToo(): void
    {
        $app = $this->app(['ghala' => [], 'services' => ['ghala' => ['key' => 'ghala_live_svc_secret']]]);
        (new GhalaServiceProvider($app))->register();

        $this->assertFalse($app->make(Ghala::class)->isTestKey());
    }
}
