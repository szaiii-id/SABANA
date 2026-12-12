<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use Database\Seeders\AdminSeeder;
use Tests\TestCase;

final class AdminSeederPasswordTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['ADMIN_INITIAL_PASSWORD'], $_SERVER['ADMIN_INITIAL_PASSWORD']);
        putenv('ADMIN_INITIAL_PASSWORD');

        parent::tearDown();
    }

    public function test_initial_password_uses_env_override(): void
    {
        $_ENV['ADMIN_INITIAL_PASSWORD'] = 'EnvProvidedPassword!9';
        $_SERVER['ADMIN_INITIAL_PASSWORD'] = 'EnvProvidedPassword!9';
        putenv('ADMIN_INITIAL_PASSWORD=EnvProvidedPassword!9');

        $this->assertSame('EnvProvidedPassword!9', AdminSeeder::initialPassword());
    }

    public function test_initial_password_fails_in_production_without_env(): void
    {
        unset($_ENV['ADMIN_INITIAL_PASSWORD'], $_SERVER['ADMIN_INITIAL_PASSWORD']);
        putenv('ADMIN_INITIAL_PASSWORD');
        $this->app->instance('env', 'production');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_INITIAL_PASSWORD wajib diisi');

        AdminSeeder::initialPassword();
    }

    public function test_initial_password_falls_back_to_development_default_locally(): void
    {
        unset($_ENV['ADMIN_INITIAL_PASSWORD'], $_SERVER['ADMIN_INITIAL_PASSWORD']);
        putenv('ADMIN_INITIAL_PASSWORD');

        $this->assertSame(AdminSeeder::DEFAULT_PASSWORD, AdminSeeder::initialPassword());
    }
}
