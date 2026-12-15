<?php
namespace Tests\Feature;

use App\Models\Event;
use App\Providers\AppServiceProvider;
use Tests\TestCase;

class OrganizerProtectionTest extends TestCase
{
    private ?string $credentialFile = null;

    protected function tearDown(): void
    {
        if ($this->credentialFile !== null) { @unlink($this->credentialFile); }
        parent::tearDown();
    }

    private function enableGate(): void
    {
        $this->credentialFile = tempnam(sys_get_temp_dir(), 'seats-organizer-test-');
        file_put_contents($this->credentialFile, json_encode([
            'username' => 'test-organizer',
            // Synthetic test fixture only; production helper uses cost12 and hidden input.
            'password_hash' => password_hash('synthetic-test-password', PASSWORD_BCRYPT, ['cost' => 4]),
        ], JSON_THROW_ON_ERROR));
        config(['organizer.enabled' => true, 'organizer.credentials_file' => $this->credentialFile,
            'app.url' => 'https://seats.example.test']);
        (new AppServiceProvider($this->app))->boot();
    }

    public function test_all_organizer_get_routes_require_credentials(): void
    {
        $this->enableGate();
        $event = $this->event();
        foreach (['/', '/events/create', '/organizer/events/'.$event->id] as $path) {
            $response = $this->get('https://seats.example.test'.$path);
            $response->assertStatus(401)->assertHeader('WWW-Authenticate', 'Basic realm="Seats Organizer", charset="UTF-8"');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_direct_unauthenticated_event_post_is_rejected_before_mutation(): void
    {
        $this->enableGate();
        $this->app['env'] = 'local'; // Real CSRF stack: gate must run first, no token supplied.
        $this->post('https://seats.example.test/events', ['title' => 'Unauthorized', 'capacity' => 2])
            ->assertStatus(401);
        $this->assertSame(0, Event::count());
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->enableGate();
        foreach ([['test-organizer', 'wrong'], ['wrong-user', 'synthetic-test-password']] as [$user, $password]) {
            $this->withBasicAuth($user, $password)->get('https://seats.example.test/')->assertStatus(401);
        }
    }

    public function test_valid_credentials_allow_organizer_get_and_event_creation(): void
    {
        $this->enableGate();
        $this->withBasicAuth('test-organizer', 'synthetic-test-password');
        $this->get('https://seats.example.test/')->assertOk();
        $this->get('https://seats.example.test/events/create')->assertOk();
        $this->post('https://seats.example.test/events', ['title' => 'Protected event',
            'date' => now()->addDays(3)->format('Y-m-d'), 'time' => '14:00', 'capacity' => 2])->assertRedirect();
        $event = Event::firstOrFail();
        $this->get('https://seats.example.test/organizer/events/'.$event->id)->assertOk();
        $this->assertSame('Protected event', $event->title);
    }

    public function test_missing_or_invalid_credentials_fail_closed_but_public_pages_work(): void
    {
        $this->enableGate();
        $event = $this->event();
        foreach (['{}', '{invalid', json_encode(['username' => 'test-organizer', 'password_hash' => 'plaintext'])] as $contents) {
            file_put_contents($this->credentialFile, $contents);
            $this->get('https://seats.example.test/')->assertStatus(503)->assertHeaderMissing('WWW-Authenticate');
        }
        unlink($this->credentialFile);
        $this->get('https://seats.example.test/')->assertStatus(503);
        $this->get('https://seats.example.test/events/'.$event->id)->assertOk();
    }

    public function test_enabled_gate_rejects_http_and_untrusted_forwarded_https(): void
    {
        $this->enableGate();
        $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('http://seats.example.test/')
            ->assertStatus(403)->assertHeaderMissing('WWW-Authenticate');
    }

    public function test_public_registration_and_private_cancellation_need_no_organizer_credentials(): void
    {
        $this->enableGate();
        $event = $this->event();
        $this->get('https://seats.example.test/events/'.$event->id)->assertOk()->assertDontSee('Main navigation');
        $response = $this->post('https://seats.example.test/events/'.$event->id.'/registrations',
            ['name' => 'Public attendee', 'email' => 'public-gate-test@example.test']);
        $response->assertRedirect();
        $link = $response->headers->get('Location');
        $this->flushSession();
        $this->get($link)->assertOk()->assertSee('Status: confirmed');
        $this->post($link.'/cancel')->assertRedirect($link);
        $this->get($link)->assertOk()->assertSee('Status: cancelled');
    }

    public function test_reviewer_mode_still_allows_one_command_demo_without_credentials(): void
    {
        config(['organizer.enabled' => false, 'organizer.credentials_file' => '/missing-reviewer-credentials']);
        $this->get('/')->assertOk();
        $this->get('/events/create')->assertOk();
        $this->post('/events', ['title' => 'Reviewer event', 'date' => now()->addDays(3)->format('Y-m-d'),
            'time' => '14:00', 'capacity' => 2])->assertRedirect();
        $this->assertSame(1, Event::count());
    }

    public function test_valid_basic_credentials_do_not_bypass_csrf(): void
    {
        $this->enableGate();
        $this->app['env'] = 'local';
        $this->withBasicAuth('test-organizer', 'synthetic-test-password')->post('https://seats.example.test/events',
            ['title' => 'Missing CSRF'])->assertStatus(419);
        $this->assertSame(0, Event::count());
    }

    public function test_failed_basic_attempts_are_rate_limited_without_blocking_public_details(): void
    {
        $this->enableGate();
        $event = $this->event();
        for ($i = 0; $i < 10; $i++) {
            $this->get('https://seats.example.test/')->assertStatus(401);
        }
        $this->get('https://seats.example.test/')->assertStatus(429)->assertHeader('Retry-After');
        $this->get('https://seats.example.test/events/'.$event->id)->assertOk();
    }
}
