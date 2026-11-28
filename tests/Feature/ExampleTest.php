<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_landing_page_returns_a_successful_response(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_the_services_catalog_is_public(): void
    {
        $this->get(route('services.index'))->assertOk();
    }
}
