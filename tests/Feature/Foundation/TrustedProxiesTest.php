<?php

namespace Tests\Feature\Foundation;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * TRUSTED_PROXIES dipakai saat aplikasi berjalan di belakang proxy HTTPS, misalnya deploy testing di Vercel.
 */
class TrustedProxiesTest extends TestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    public function test_forwarded_https_is_trusted_only_when_proxies_are_configured(): void
    {
        Route::get('/_uji-skema', fn (): string => request()->getScheme());
        $header = ['X-Forwarded-Proto' => 'https'];

        $this->get('/_uji-skema', $header)->assertSee('http')->assertDontSee('https');

        config(['app.trusted_proxies' => '*']);
        (new AppServiceProvider($this->app))->boot();

        $this->get('/_uji-skema', $header)->assertSee('https');
    }
}
