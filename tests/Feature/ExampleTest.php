<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_dashboard_and_admin_route_redirects_to_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/admin/upload-excel')->assertRedirect(route('login'));
    }
}
