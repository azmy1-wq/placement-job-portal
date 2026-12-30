<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('urls')]
    public function test_every_response_has_the_security_headers(string $url): void
    {
        $response = $this->get($url)
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function urls(): array
    {
        return ['page' => ['/login'], 'api' => ['/api/v1/opportunities'], 'error' => ['/missing']];
    }

    public function test_https_responses_ask_the_browser_to_stay_on_https(): void
    {
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
