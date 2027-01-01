<?php


/**
 * Covers app service provider test behavior with automated tests.
 */

namespace Tests\Feature\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    public function test_windows_serve_command_passes_temp_environment_variables_to_php(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('The Windows PHP server environment is only configured on Windows.');
        }

        $this->assertContains('TEMP', ServeCommand::$passthroughVariables);
        $this->assertContains('TMP', ServeCommand::$passthroughVariables);
    }
}
