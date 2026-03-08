<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    public function test_login_route_redirects_to_frontend_dashboard_login(): void
    {
        config(['app.frontend_url' => 'http://127.0.0.1:5173']);

        $this->get('/login')
            ->assertRedirect('http://127.0.0.1:5173/login');
    }
}

