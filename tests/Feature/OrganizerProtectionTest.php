<?php
namespace Tests\Feature;

use App\Models\Event;
use App\Providers\AppServiceProvider;
use Tests\TestCase;

class OrganizerProtectionTest extends TestCase
{
    private ?string $credentialFile = null;
    private string $password = 'synthetic-test-password';
    private string $username = 'admin';

    protected function tearDown(): void
    {
        if ($this->credentialFile !== null) { @unlink($this->credentialFile); }
        parent::tearDown();
    }
    private function enableGate(): void
    {
        $this->credentialFile = tempnam(sys_get_temp_dir(), 'seats-organizer-test-');
        $this->writeCredentials($this->username, $this->password);
        config(['organizer.enabled' => true, 'organizer.credentials_file' => $this->credentialFile,
            'app.url' => 'https://seats.example.test', 'session.secure' => true, 'deployment.trusted_proxies' => []]);
        (new AppServiceProvider($this->app))->boot();
    }
    private function writeCredentials(string $username, string $password): void
    {
        file_put_contents($this->credentialFile, json_encode(['username' => $username,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 4])], JSON_THROW_ON_ERROR));
    }
    private function rememberSessionCookie(): void
    {
        $this->withCookie(config('session.cookie'), $this->app['session.store']->getId());
    }
    private function signIn(): void
    {
        $this->post('https://seats.example.test/login', ['username' => $this->username, 'password' => $this->password])
            ->assertRedirect(route('events.index'));
        $this->rememberSessionCookie();
    }
    public function test_login_page_has_labels_privacy_headers_and_no_basic_challenge(): void
    {
        $this->enableGate();
        $response = $this->get('https://seats.example.test/login');
        $response->assertOk()->assertSee('Welcome back')->assertSee('Sign in to manage your events.')
            ->assertSee('Username')->assertSee('Password')->assertSee('Show password')->assertSee('Sign in')
            ->assertHeaderMissing('WWW-Authenticate')->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee($this->password)->assertDontSee(json_decode(file_get_contents($this->credentialFile), true)['password_hash']);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
    public function test_all_organizer_get_routes_redirect_guests_to_fixed_login(): void
    {
        $this->enableGate(); $event = $this->event();
        foreach (['/', '/events/create', '/organizer/events/'.$event->id] as $path) {
            $response = $this->get('https://seats.example.test'.$path);
            $response->assertRedirect(route('login'))->assertHeaderMissing('WWW-Authenticate');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->getJson('https://seats.example.test/')->assertUnauthorized()->assertHeaderMissing('WWW-Authenticate');
    }
    public function test_basic_authorization_header_no_longer_grants_access(): void
    {
        $this->enableGate();
        $this->withBasicAuth($this->username, $this->password)->get('https://seats.example.test/')
            ->assertRedirect(route('login'))->assertHeaderMissing('WWW-Authenticate');
        $this->assertFalse(session()->has('organizer_auth'));
    }
    public function test_direct_unauthenticated_event_post_is_rejected_before_mutation(): void
    {
        $this->enableGate(); $this->app['env'] = 'local';
        $this->post('https://seats.example.test/events', ['title' => 'Unauthorized', 'capacity' => 2])->assertUnauthorized();
        $this->assertSame(0, Event::count());
    }
    public function test_login_regenerates_session_and_csrf_and_allows_organizer_work(): void
    {
        $this->enableGate();
        $this->get('https://seats.example.test/login')->assertOk();
        $oldId = session()->getId(); $oldToken = session()->token(); $this->rememberSessionCookie();
        $this->signIn();
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertTrue(session()->has('organizer_auth'));
        $this->assertNotSame($this->password, session('organizer_auth'));
        $this->get('https://seats.example.test/')->assertOk()->assertSee('Log out');
        $this->get('https://seats.example.test/events/create')->assertOk();
        $this->post('https://seats.example.test/events', ['title' => 'Protected event',
            'date' => now()->addDays(3)->format('Y-m-d'), 'time' => '14:00', 'capacity' => 2])->assertRedirect();
        $event = Event::firstOrFail();
        $this->get('https://seats.example.test/organizer/events/'.$event->id)->assertOk();
        $this->assertSame('Protected event', $event->title);
    }
    public function test_invalid_credentials_give_generic_errors_without_flashing_password(): void
    {
        $this->enableGate();
        foreach ([[$this->username, 'wrong-test-password'], ['wrong-user', $this->password]] as [$user, $password]) {
            $this->post('https://seats.example.test/login', ['username' => $user, 'password' => $password])
                ->assertRedirect(route('login'))->assertSessionHasErrors('credentials')->assertSessionMissing('organizer_auth');
            $this->assertSame($user, session('_old_input.username'));
            $this->assertNull(session('_old_input.password'));
        }
        $this->get('https://seats.example.test/login')->assertDontSee($this->password);
    }
    public function test_failed_logins_are_rate_limited_without_blocking_public_pages(): void
    {
        $this->enableGate(); $event = $this->event();
        for ($i = 0; $i < 10; $i++) {
            $this->post('https://seats.example.test/login', ['username' => $this->username, 'password' => 'wrong'])
                ->assertRedirect(route('login'))->assertSessionHasErrors('credentials');
        }
        $this->post('https://seats.example.test/login', ['username' => $this->username, 'password' => 'wrong'])
            ->assertStatus(429)->assertHeader('Retry-After')->assertSee('Too many sign-in attempts.');
        $this->get('https://seats.example.test/events/'.$event->id)->assertOk();
    }
    public function test_missing_or_invalid_credentials_fail_closed_but_public_pages_work(): void
    {
        $this->enableGate(); $event = $this->event();
        foreach (['{}', 'null', '{invalid', json_encode(['username' => 'admin', 'password_hash' => 'plaintext'])] as $contents) {
            file_put_contents($this->credentialFile, $contents);
            $this->get('https://seats.example.test/')->assertStatus(503);
            $this->get('https://seats.example.test/login')->assertStatus(503)->assertHeaderMissing('WWW-Authenticate');
        }
        unlink($this->credentialFile);
        $this->get('https://seats.example.test/')->assertStatus(503);
        $this->get('https://seats.example.test/events/'.$event->id)->assertOk();
    }
    public function test_enabled_protection_rejects_insecure_login_and_spoofed_https(): void
    {
        $this->enableGate();
        foreach (['/', '/login'] as $path) {
            $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('http://seats.example.test'.$path)
                ->assertForbidden()->assertHeaderMissing('WWW-Authenticate');
        }
        $this->post('http://seats.example.test/login', ['username' => $this->username, 'password' => $this->password])->assertForbidden();
    }
    public function test_public_registration_and_private_cancellation_need_no_login(): void
    {
        $this->enableGate(); $event = $this->event();
        $this->get('https://seats.example.test/events/'.$event->id)->assertOk()
            ->assertDontSee('Main navigation')->assertDontSee('Log out')->assertDontSee('Sign in');
        $response = $this->post('https://seats.example.test/events/'.$event->id.'/registrations',
            ['name' => 'Public attendee', 'email' => 'public-session-test@example.test']);
        $response->assertRedirect(); $link = $response->headers->get('Location'); $this->flushSession();
        $this->get($link)->assertOk()->assertSee('Status: confirmed')->assertDontSee('Log out')->assertDontSee('Sign in');
        $this->post($link.'/cancel')->assertRedirect($link);
        $this->get($link)->assertOk()->assertSee('Status: cancelled');
    }
    public function test_reviewer_mode_remains_open_without_credentials(): void
    {
        config(['organizer.enabled' => false, 'organizer.credentials_file' => '/missing-reviewer-credentials']);
        $this->get('/')->assertOk()->assertDontSee('Log out');
        $this->get('/events/create')->assertOk();
        $this->get('/login')->assertOk()->assertSee('Reviewer mode is enabled.');
        $this->post('/events', ['title' => 'Reviewer event', 'date' => now()->addDays(3)->format('Y-m-d'),
            'time' => '14:00', 'capacity' => 2])->assertRedirect();
        $this->assertSame(1, Event::count());
        $this->post('/login', ['username' => 'reviewer', 'password' => 'not-a-production-password'])
            ->assertRedirect(route('events.index'))->assertSessionMissing('organizer_auth');
    }
    public function test_login_and_logout_require_csrf_and_valid_token_flow_works(): void
    {
        $this->enableGate(); $this->app['env'] = 'local';
        $this->post('https://seats.example.test/login', ['username' => $this->username, 'password' => $this->password])
            ->assertStatus(419)->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get('https://seats.example.test/login')->assertOk(); $this->rememberSessionCookie();
        $this->post('https://seats.example.test/login', ['username' => $this->username,
            'password' => $this->password, '_token' => session()->token()])->assertRedirect(route('events.index'));
        $this->rememberSessionCookie();
        $this->post('https://seats.example.test/events', ['title' => 'No CSRF'])->assertStatus(419);
        $this->post('https://seats.example.test/logout')->assertStatus(419);
        $this->assertTrue(session()->has('organizer_auth'));
        $this->post('https://seats.example.test/logout', ['_token' => session()->token()])->assertRedirect(route('login'));
        $this->assertFalse(session()->has('organizer_auth'));
    }
    public function test_logout_invalidates_session_and_regenerates_csrf(): void
    {
        $this->enableGate(); $this->signIn();
        $oldId = session()->getId(); $oldToken = session()->token();
        $this->post('https://seats.example.test/logout')->assertRedirect(route('login'));
        $this->assertFalse(session()->has('organizer_auth'));
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->rememberSessionCookie();
        $this->get('https://seats.example.test/')->assertRedirect(route('login'));
    }
    public function test_login_ignores_external_redirects_in_input_referer_and_intended_session(): void
    {
        $this->enableGate();
        $this->withSession(['url.intended' => 'https://untrusted.example/steal']);
        $this->withHeader('Referer', 'https://untrusted.example/steal')->post('https://seats.example.test/login',
            ['username' => $this->username, 'password' => $this->password, 'redirect' => '//untrusted.example/steal',
                'return_to' => 'https://untrusted.example/steal'])->assertRedirect(route('events.index'));
    }
    public function test_login_validation_redirect_is_fixed_and_password_is_not_old_input(): void
    {
        $this->enableGate();
        $this->withHeader('Referer', 'https://untrusted.example/steal')->post('https://seats.example.test/login',
            ['username' => '', 'password' => $this->password])->assertRedirect(route('login'))->assertSessionHasErrors('username');
        $this->assertNull(session('_old_input.password'));
        $this->get('https://seats.example.test/login')->assertDontSee($this->password);
    }
    public function test_password_hash_rotation_revokes_session_without_changing_app_key(): void
    {
        $this->enableGate(); $this->signIn(); $key = config('app.key');
        $oldId = session()->getId(); $oldToken = session()->token();
        $this->writeCredentials($this->username, 'new-synthetic-test-password');
        $this->get('https://seats.example.test/')->assertRedirect(route('login'));
        $this->assertFalse(session()->has('organizer_auth'));
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertSame($key, config('app.key'));
        $this->password = 'new-synthetic-test-password'; $this->signIn();
        $this->get('https://seats.example.test/')->assertOk();
    }
    public function test_username_rotation_also_revokes_session(): void
    {
        $this->enableGate(); $this->signIn();
        $this->writeCredentials('changed-admin', $this->password);
        $this->get('https://seats.example.test/')->assertRedirect(route('login'));
        $this->assertFalse(session()->has('organizer_auth'));
    }
    public function test_missing_file_revokes_session_and_logout_still_works(): void
    {
        $this->enableGate(); $this->signIn();
        unlink($this->credentialFile);
        $this->get('https://seats.example.test/')->assertStatus(503);
        $this->assertFalse(session()->has('organizer_auth'));
        $this->post('https://seats.example.test/logout')->assertRedirect(route('login'));
    }
    public function test_authenticated_login_page_redirects_home_and_logout_is_post_only(): void
    {
        $this->enableGate(); $this->signIn();
        $this->get('https://seats.example.test/login')->assertRedirect(route('events.index'));
        $this->get('https://seats.example.test/logout')->assertStatus(405);
        $this->assertTrue(session()->has('organizer_auth'));
    }
    public function test_secure_session_cookie_and_no_store_on_login(): void
    {
        $this->enableGate();
        $response = $this->get('https://seats.example.test/login'); $response->assertOk();
        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure()); $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
    public function test_password_spaces_are_not_trimmed(): void
    {
        $this->enableGate(); $this->password = '  synthetic password with spaces  ';
        $this->writeCredentials($this->username, $this->password); $this->signIn();
        $this->get('https://seats.example.test/')->assertOk();
    }
}
