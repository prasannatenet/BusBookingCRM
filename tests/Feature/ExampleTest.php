<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_homepage_shows_tours_without_authentication(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Explore upcoming tours');

        $this->assertGuest();
    }
}
