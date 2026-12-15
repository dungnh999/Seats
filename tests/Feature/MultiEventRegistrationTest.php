<?php
namespace Tests\Feature;

use App\Enums\RegistrationStatus as Status;
use App\Services\RegistrationService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MultiEventRegistrationTest extends TestCase
{
    public function test_same_email_registers_in_two_events_with_independent_tokens_and_duplicate_rules(): void
    {
        $service=app(RegistrationService::class); $a=$this->event(); $b=$this->event();
        $ra=$service->register($a->id,'Same attendee',' SAME@example.test ');
        $rb=$service->register($b->id,'Same attendee','same@example.test');
        $this->assertSame(Status::Confirmed,$ra['registration']->status);
        $this->assertSame(Status::Confirmed,$rb['registration']->status);
        $this->assertNotSame($ra['token'],$rb['token']);
        $this->assertNotSame($ra['registration']->cancel_token_hash,$rb['registration']->cancel_token_hash);
        try { $service->register($a->id,'Duplicate','same@example.test'); $this->fail('Duplicate in event A accepted.'); }
        catch(ValidationException $error) { $this->assertArrayHasKey('email',$error->errors()); }
        $this->assertSame(1,$a->registrations()->active()->count());
        $this->assertSame(1,$b->registrations()->active()->count());
        // A bearer link does not depend on the session in which it was issued.
        foreach([$ra['token'],$rb['token']] as $token) {
            $this->flushSession();
            $this->get(route('registrations.show',['token'=>$token]))->assertOk()->assertSee('Status: confirmed');
        }
    }

    public function test_cancel_and_fifo_promotion_are_scoped_to_one_event_and_reregistration_joins_its_tail(): void
    {
        $service=app(RegistrationService::class); $a=$this->event(); $b=$this->event();
        $ra=$service->register($a->id,'Same attendee','same@example.test');
        $rb=$service->register($b->id,'Same attendee','same@example.test');
        $aFirst=$service->register($a->id,'A first','first@example.test');
        $aSecond=$service->register($a->id,'A second','second@example.test');
        $bFirst=$service->register($b->id,'B first','first@example.test');
        $bBefore=$b->registrations()->orderBy('id')->get()->toJson();
        $service->cancel($ra['token']);
        $this->assertSame(Status::Cancelled,$ra['registration']->fresh()->status);
        $this->assertSame(Status::Confirmed,$aFirst['registration']->fresh()->status);
        $this->assertSame(Status::Waitlisted,$aSecond['registration']->fresh()->status);
        $this->assertSame(Status::Confirmed,$rb['registration']->fresh()->status);
        $this->assertSame(Status::Waitlisted,$bFirst['registration']->fresh()->status);
        $this->assertSame($bBefore,$b->registrations()->orderBy('id')->get()->toJson());
        $again=$service->register($a->id,'Same attendee','same@example.test');
        $this->assertNotSame($ra['token'],$again['token']);
        $this->assertSame(2,$service->position($again['registration']));
        $service->cancel($ra['token']);
        $this->assertSame(Status::Waitlisted,$again['registration']->fresh()->status);
        $this->assertSame($bBefore,$b->registrations()->orderBy('id')->get()->toJson());
        $this->flushSession();
        $this->get(route('registrations.show',['token'=>$ra['token']]))->assertOk()->assertSee('Status: cancelled');
        $this->flushSession();
        $this->get(route('registrations.show',['token'=>$rb['token']]))->assertOk()->assertSee('Status: confirmed');
    }
}
