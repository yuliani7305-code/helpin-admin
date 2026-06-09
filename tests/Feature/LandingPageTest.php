<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_landing_page_is_publicly_available(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('HELP-IN')
            ->assertSee('Download Aplikasi')
            ->assertSee('/login');
    }
}
