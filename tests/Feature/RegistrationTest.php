<?php
namespace Tests\Feature;
use App\Enums\RegistrationStatus as Status;
use App\Models\{Event,Registration};
use App\Services\RegistrationService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
class RegistrationTest extends TestCase
{
    public function test_capacity_two_http_lifecycle_and_reload_consistency(): void {
        $this->post('/events',['title'=>'Lifecycle check','date'=>now()->addDays(3)->format('Y-m-d'),'time'=>'15:00','capacity'=>2])->assertRedirect();
        $event=Event::firstOrFail(); $links=[];
        foreach(['A','B','C','D'] as $name) {
            $response=$this->post('/events/'.$event->id.'/registrations',['name'=>$name,'email'=>strtolower($name).'@example.test']);
            $response->assertRedirect(); $links[$name]=$response->headers->get('Location');
        }
        foreach(['A','B'] as $name) $this->get($links[$name])->assertOk()->assertSee('Status: confirmed');
        $this->get($links['C'])->assertSee('Waitlist position: 1');
        $this->get($links['D'])->assertSee('Waitlist position: 2');
        $this->post($links['A'].'/cancel')->assertRedirect($links['A']);
        $this->get($links['C'])->assertSee('Status: confirmed');
        $this->get($links['D'])->assertSee('Waitlist position: 1');
        $this->post($links['A'].'/cancel')->assertRedirect();
        $this->get($links['A'])->assertSee('Status: cancelled');
        $this->get($links['D'])->assertSee('Status: waitlisted');
        $this->get('/events/'.$event->id)->assertOk()->assertSee('Confirmed: 2')->assertSee('Waitlist: 1');
        $this->assertSame(2,$event->confirmedRegistrations()->count());
    }
    public function test_create_event_and_validation(): void {
        $payload=['title'=>'Workshop','date'=>now()->addDays(2)->format('Y-m-d'),'time'=>'14:30','capacity'=>3];
        $this->post('/events',$payload)->assertRedirect();
        $e=Event::firstOrFail(); $this->assertSame('07:30',$e->starts_at->format('H:i'));
        foreach([0,-1,1.5,10001] as $capacity) $this->post('/events',array_replace($payload,['capacity'=>$capacity]))->assertSessionHasErrors('capacity');
        $this->post('/events',array_replace($payload,['title'=>'']))->assertSessionHasErrors('title');
        $this->post('/events',array_replace($payload,['date'=>'2020-01-01']))->assertSessionHasErrors('date');
    }
    public function test_capacity_fifo_and_positions(): void {
        $s=app(RegistrationService::class); $e=$this->event();
        $a=$s->register($e->id,'A','a@example.test'); $b=$s->register($e->id,'B','b@example.test'); $c=$s->register($e->id,'C','c@example.test');
        $this->assertSame(Status::Confirmed,$a['registration']->status);
        $this->assertSame(Status::Waitlisted,$b['registration']->status);
        $this->assertSame(1,$s->position($b['registration'])); $this->assertSame(2,$s->position($c['registration']));
        $s->cancel($a['token']);
        $this->assertSame(Status::Confirmed,$b['registration']->fresh()->status);
        $this->assertSame(1,$s->position($c['registration']->fresh()));
        $s->cancel($a['token']); $this->assertSame(Status::Waitlisted,$c['registration']->fresh()->status);
    }
    public function test_waitlist_cancellation_does_not_promote(): void {
        $s=app(RegistrationService::class); $e=$this->event(); $s->register($e->id,'A','a@example.test');
        $b=$s->register($e->id,'B','b@example.test'); $c=$s->register($e->id,'C','c@example.test');
        $s->cancel($b['token']); $this->assertSame(Status::Waitlisted,$c['registration']->fresh()->status); $this->assertSame(1,$s->position($c['registration']->fresh()));
    }
    public function test_duplicate_normalized_email_is_rejected(): void {
        $s=app(RegistrationService::class); $e=$this->event(); $s->register($e->id,'A',' A@EXAMPLE.TEST ');
        $this->expectException(ValidationException::class); $s->register($e->id,'B','a@example.test');
    }
    public function test_reregistration_gets_new_identity_and_old_token_stays_cancelled(): void {
        $s=app(RegistrationService::class); $e=$this->event(); $a=$s->register($e->id,'A','a@example.test'); $s->cancel($a['token']);
        $b=$s->register($e->id,'B','a@example.test'); $s->cancel($a['token']);
        $this->assertNotSame($a['token'],$b['token']); $this->assertSame(Status::Confirmed,$b['registration']->fresh()->status);
    }
    public function test_cancel_without_waitlist_frees_seat(): void {
        $s=app(RegistrationService::class); $e=$this->event(); $a=$s->register($e->id,'A','a@example.test'); $s->cancel($a['token']);
        $this->assertSame(0,$e->confirmedRegistrations()->count());
    }
    public function test_started_event_rejects_registration_and_active_cancel(): void {
        $s=app(RegistrationService::class); $e=$this->event(); $a=$s->register($e->id,'A','a@example.test'); $e->starts_at=now()->subSecond(); $e->save();
        foreach([fn()=>$s->register($e->id,'B','b@example.test'),fn()=>$s->cancel($a['token'])] as $action) {
            try { $action(); $this->fail('Closed mutation accepted'); } catch(ValidationException) { $this->assertSame(Status::Confirmed,$a['registration']->fresh()->status); }
        }
    }
    public function test_invalid_token_and_no_get_mutation(): void {
        $this->get('/registrations/'.str_repeat('a',64))->assertNotFound();
        $this->post('/registrations/invalid/cancel')->assertNotFound();
        $s=app(RegistrationService::class); $a=$s->register($this->event()->id,'A','a@example.test');
        $this->get('/registrations/'.$a['token'].'/cancel')->assertStatus(405);
        $this->assertSame(Status::Confirmed,$a['registration']->fresh()->status);
    }
    public function test_public_projection_and_private_headers(): void {
        $e=$this->event(); $e->title='</title><script>alert(1)</script>'; $e->save();
        $a=app(RegistrationService::class)->register($e->id,'<script>alert(1)</script>','private@example.test');
        $this->get('/events/'.$e->id)->assertOk()->assertDontSee('private@example.test')->assertDontSee($a['token'])->assertDontSee($a['registration']->cancel_token_hash)->assertDontSee('<script>',false);
        $response=$this->get('/registrations/'.$a['token']); $response->assertOk()->assertHeader('Referrer-Policy','no-referrer');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
    }
    public function test_client_cannot_choose_status_or_cancel_another_registration(): void {
        $e=$this->event(); $s=app(RegistrationService::class); $a=$s->register($e->id,'A','a@example.test');
        $this->post('/events/'.$e->id.'/registrations',['name'=>'B','email'=>'b@example.test','status'=>'confirmed','event_id'=>999,'cancel_token_hash'=>'forged'])->assertRedirect();
        $this->assertSame(1,$e->confirmedRegistrations()->count());
        $this->post('/registrations/'.str_repeat('f',64).'/cancel',['id'=>$a['registration']->id])->assertNotFound();
        $this->assertSame(Status::Confirmed,$a['registration']->fresh()->status);
    }
    public function test_failure_during_promotion_rolls_back_cancellation(): void {
        $s=app(RegistrationService::class); $e=$this->event(); $a=$s->register($e->id,'A','a@example.test'); $b=$s->register($e->id,'B','b@example.test');
        Registration::updating(function(Registration $r)use($b){ if($r->id===$b['registration']->id) throw new \RuntimeException('Injected promotion failure'); });
        try { $s->cancel($a['token']); $this->fail('Expected failure'); } catch(\RuntimeException $error) { $this->assertSame('Injected promotion failure',$error->getMessage()); }
        finally { Registration::flushEventListeners(); }
        $this->assertSame(Status::Confirmed,$a['registration']->fresh()->status); $this->assertNull($a['registration']->fresh()->cancelled_at);
        $this->assertSame(Status::Waitlisted,$b['registration']->fresh()->status);
    }
    public function test_csrf_is_required_when_unit_test_bypass_is_disabled(): void {
        $this->app['env']='local';
        $this->post('/events',['title'=>'Forged'])->assertStatus(419);
    }
    public function test_private_lookup_is_rate_limited(): void {
        $path='/registrations/'.str_repeat('a',64);
        for($i=0;$i<30;$i++) $this->get($path)->assertNotFound();
        $this->get($path)->assertStatus(429)->assertHeader('Referrer-Policy','no-referrer');
    }
}
