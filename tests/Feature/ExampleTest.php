<?php


/**
 * Covers example test behavior with automated tests.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_the_root_to_a_chat(): void
    {
        $response = $this->get('/');

        $response->assertRedirect();
    }
}
