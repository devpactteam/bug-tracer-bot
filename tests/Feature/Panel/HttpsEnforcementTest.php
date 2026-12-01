<?php

namespace Tests\Feature\Panel;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HttpsEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.force_https' => true,
            'app.https_hsts_max_age' => 31536000,
        ]);
    }

    public function test_login_page_redirects_to_https_before_rendering_the_form(): void
    {
        $this->get('/panel/login')
            ->assertRedirect('https://localhost/panel/login');
    }

    public function test_insecure_login_submission_is_rejected(): void
    {
        $this->post('/panel/login', [
            'username' => 'panel_user',
            'password' => 'password',
        ])->assertBadRequest();
    }

    public function test_secure_login_page_sends_hsts_header(): void
    {
        $this->get('https://localhost/panel/login')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_login_accepts_https_forwarded_by_a_configured_proxy(): void
    {
        config(['app.trusted_proxies' => ['127.0.0.1']]);

        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/panel/login')->assertOk();
    }

    public function test_login_rejects_forwarded_https_from_an_untrusted_proxy(): void
    {
        config(['app.trusted_proxies' => ['192.0.2.1']]);

        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get('/panel/login')->assertRedirect('https://localhost/panel/login');
    }
}
