<?php
namespace Tests\Feature;

use App\Enums\RegistrationStatus as Status;
use App\Models\Registration;
use App\Providers\AppServiceProvider;
use App\Services\RegistrationService;
use Tests\TestCase;

class EventUpdateTest extends TestCase
{
    private function payload($capacity): array { return ['title'=>'Updated event','date'=>now()->addDays(3)->format('Y-m-d'),'time'=>'14:30','capacity'=>$capacity]; }
    private function register($event, string $name): array { return app(RegistrationService::class)->register($event->id,$name,strtolower($name).'@example.test'); }
    private function update($event, int $capacity) { return $this->put('/organizer/events/'.$event->id,$this->payload($capacity)); }

    public function test_information_update_and_increase_without_waitlist_preserve_links(): void {
        $e=$this->event(); $a=$this->register($e,'A');
        $this->update($e,3)->assertRedirect('/organizer/events/'.$e->id)->assertSessionHas('success');
        $this->assertSame('Updated event',$e->fresh()->title); $this->assertSame(3,$e->fresh()->capacity);
        $this->assertSame('07:30',$e->fresh()->starts_at->format('H:i'));
        $this->get('/events/'.$e->id)->assertOk()->assertSee('Updated event')->assertDontSee('Edit event');
        $this->get('/registrations/'.$a['token'])->assertOk()->assertSee('Status: confirmed');
        $this->get('/organizer/events/'.$e->id)->assertSee('Edit event');
        $this->get('/organizer/events/'.$e->id.'/edit')->assertOk()->assertSee('Current capacity: 3');
    }
    public function test_increase_promotes_fifo_and_stops_at_capacity(): void {
        $e=$this->event(); $this->register($e,'A'); $b=$this->register($e,'B'); $c=$this->register($e,'C'); $d=$this->register($e,'D');
        $this->update($e,3)->assertRedirect();
        $this->assertSame(Status::Confirmed,$b['registration']->fresh()->status); $this->assertSame(Status::Confirmed,$c['registration']->fresh()->status);
        $this->assertSame(Status::Waitlisted,$d['registration']->fresh()->status); $this->assertSame(1,app(RegistrationService::class)->position($d['registration']->fresh()));
        $this->update($e,10)->assertRedirect(); $this->assertSame(Status::Confirmed,$d['registration']->fresh()->status); $this->assertSame(4,$e->confirmedRegistrations()->count());
    }
    public function test_reduction_equal_to_confirmed_allowed_below_rejected_and_event_isolated(): void {
        $a=$this->event(3); $b=$this->event(); $this->register($a,'A'); $this->register($a,'B'); $this->register($b,'C'); $wait=$this->register($b,'D');
        $this->update($a,2)->assertRedirect(); $this->update($a,1)->assertSessionHasErrors('capacity');
        $this->assertSame(2,$a->fresh()->capacity); $this->assertSame(1,$b->fresh()->capacity); $this->assertSame(Status::Waitlisted,$wait['registration']->fresh()->status);
    }
    public function test_invalid_and_started_event_are_rejected(): void {
        $e=$this->event(); foreach([0,-1,1.5,10001] as $value) $this->put('/organizer/events/'.$e->id,$this->payload($value))->assertSessionHasErrors('capacity');
        $this->put('/organizer/events/'.$e->id,array_replace($this->payload(2),['title'=>'','date'=>'2020-01-01']))->assertSessionHasErrors(['title','date']);
        $e->starts_at=now()->subSecond(); $e->save(); $this->update($e,2)->assertSessionHasErrors('event');
        $this->get('/organizer/events/'.$e->id.'/edit')->assertRedirect(); $this->assertSame(1,$e->fresh()->capacity);
    }
    public function test_promotion_failure_rolls_back_event_and_registrations(): void {
        $e=$this->event(); $this->register($e,'A'); $b=$this->register($e,'B'); $c=$this->register($e,'C');
        Registration::updating(function(Registration $r) use($c) { if($r->id===$c['registration']->id) throw new \RuntimeException('Injected failure'); });
        try { app(RegistrationService::class)->updateEvent($e->id,['title'=>'Changed','starts_at'=>now()->addDays(3),'capacity'=>3]); $this->fail('Expected rollback'); }
        catch(\RuntimeException $error) { $this->assertSame('Injected failure',$error->getMessage()); }
        finally { Registration::flushEventListeners(); }
        $this->assertSame(1,$e->fresh()->capacity); $this->assertSame('Test event',$e->fresh()->title);
        $this->assertSame(Status::Waitlisted,$b['registration']->fresh()->status); $this->assertSame(Status::Waitlisted,$c['registration']->fresh()->status);
    }
    public function test_guest_cannot_edit_or_update_when_protection_enabled(): void {
        $e=$this->event(); $file=tempnam(sys_get_temp_dir(),'seats-edit-');
        try {
            file_put_contents($file,json_encode(['username'=>'admin','password_hash'=>password_hash('test-password',PASSWORD_BCRYPT,['cost'=>4])]));
            config(['organizer.enabled'=>true,'organizer.credentials_file'=>$file,'app.url'=>'https://seats.example.test','session.secure'=>true,'deployment.trusted_proxies'=>[]]);
            (new AppServiceProvider($this->app))->boot();
            $this->get('https://seats.example.test/organizer/events/'.$e->id.'/edit')->assertRedirect(route('login'));
            $this->put('https://seats.example.test/organizer/events/'.$e->id,$this->payload(2))->assertUnauthorized();
            $this->assertSame(1,$e->fresh()->capacity);
        } finally { unlink($file); }
    }
    public function test_signed_in_organizer_can_update_with_protection_enabled(): void {
        $e=$this->event(); $file=tempnam(sys_get_temp_dir(),'seats-edit-');
        try {
            file_put_contents($file,json_encode(['username'=>'admin','password_hash'=>password_hash('test-password',PASSWORD_BCRYPT,['cost'=>4])]));
            config(['organizer.enabled'=>true,'organizer.credentials_file'=>$file,'app.url'=>'https://seats.example.test','session.secure'=>true,'deployment.trusted_proxies'=>[]]);
            (new AppServiceProvider($this->app))->boot();
            $this->post('https://seats.example.test/login',['username'=>'admin','password'=>'test-password'])->assertRedirect(route('events.index'));
            $this->withCookie(config('session.cookie'),$this->app['session.store']->getId());
            $this->get('https://seats.example.test/organizer/events/'.$e->id.'/edit')->assertOk();
            $this->put('https://seats.example.test/organizer/events/'.$e->id,$this->payload(2))->assertRedirect();
            $this->assertSame(2,$e->fresh()->capacity);
        } finally { unlink($file); }
    }
    public function test_update_requires_csrf_in_reviewer_mode(): void {
        $e=$this->event(); $this->app['env']='local'; $this->put('/organizer/events/'.$e->id,$this->payload(2))->assertStatus(419); $this->assertSame(1,$e->fresh()->capacity);
    }
}
