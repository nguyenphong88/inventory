<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Env;
use ReflectionProperty;
use Tests\TestCase;

class EnvironmentBootstrapSafetyTest extends TestCase
{
    public function test_bootstrap_disables_process_wide_putenv_without_losing_app_key(): void
    {
        $putenv = new ReflectionProperty(Env::class, 'putenv');

        if (PHP_ZTS && PHP_SAPI === 'apache2handler') {
            $this->assertFalse($putenv->getValue());
        } else {
            $this->assertTrue($putenv->getValue());
        }
        $this->assertIsString(config('app.key'));
        $this->assertNotSame('', config('app.key'));

        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringContainsString("PHP_ZTS && PHP_SAPI === 'apache2handler'", $bootstrap);
        $this->assertLessThan(
            strpos($bootstrap, 'Application::configure'),
            strpos($bootstrap, 'Env::disablePutenv')
        );
    }
}
