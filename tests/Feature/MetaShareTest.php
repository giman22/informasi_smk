<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetaShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_dan_login_punya_meta_pratinjau(): void
    {
        foreach (['/', '/admin/login'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('property="og:title"', false)
                ->assertSee('images/og-sis.png', false)
                ->assertSee('summary_large_image', false);
        }
    }
}
