<?php
namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Services\RegistrationService;
use Tests\TestCase;

class DeploymentUrlTest extends TestCase
{
    public function test_forwarded_headers_are_accepted_only_from_configured_proxy_peers(): void
    {
        config(['deployment.trusted_proxies' => ['192.0.2.10']]);
        (new AppServiceProvider($this->app))->boot();
        \Illuminate\Support\Facades\Route::get('/_qa/proxy', fn (\Illuminate\Http\Request $request) => response()->json([
            'secure' => $request->isSecure(), 'ip' => $request->ip(), 'host' => $request->getHost(),
        ]));
        $headers = ['Host' => 'seats.example.test', 'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443', 'X-Forwarded-For' => '198.51.100.7', 'X-Forwarded-Host' => 'forged.example'];
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->withHeaders($headers)
            ->get('http://seats.example.test/_qa/proxy')->assertOk()->assertJson([
                'secure' => true, 'ip' => '198.51.100.7', 'host' => 'seats.example.test',
            ]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])->withHeaders($headers)
            ->get('http://seats.example.test/_qa/proxy')->assertOk()->assertJson([
                'secure' => false, 'ip' => '192.0.2.11', 'host' => 'seats.example.test',
            ]);
    }

    public function test_https_origin_is_used_for_public_links_behind_http_proxy(): void
    {
        config(['app.url' => 'https://seats.example.test']);
        (new AppServiceProvider($this->app))->boot();
        $event = $this->event();
        $this->withHeaders(['Host' => 'internal-nas:8180', 'X-Forwarded-Host' => 'untrusted.example', 'X-Forwarded-Proto' => 'http'])
            ->get('/organizer/events/'.$event->id)->assertOk()
            ->assertSee('value="https://seats.example.test/events/'.$event->id.'"', false)
            ->assertDontSee('http://internal-nas')->assertDontSee('https://untrusted.example');
        $this->assertSame('https://seats.example.test/events/'.$event->id, route('events.show', $event));
    }

    public function test_private_management_link_uses_canonical_https_origin(): void
    {
        config(['app.url' => 'https://seats.example.test']);
        (new AppServiceProvider($this->app))->boot();
        $event = $this->event();
        $result = app(RegistrationService::class)->register($event->id, 'Deployment guest', 'deployment@example.test');
        $url = route('registrations.show', ['token' => $result['token']]);
        $this->assertStringStartsWith('https://seats.example.test/registrations/', $url);
        $this->get('/registrations/'.$result['token'])->assertOk()->assertSee('value="'.$url.'"', false)
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }
}
