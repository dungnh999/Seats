<?php
namespace App\Services;
use App\Enums\RegistrationStatus;
use App\Models\{Event,Registration};
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\ValidationException;
class RegistrationService
{
    /** Return the credential only after DB::transaction has committed. */
    public function register(int $eventId,string $name,string $email): array
    {
        $data=Validator::make(['name'=>trim($name),'email'=>strtolower(trim($email))],['name'=>'required|string|max:120','email'=>'required|string|ascii|email:rfc|max:254'])->validate();
        for($attempt=0;$attempt<3;$attempt++) {
            $token=bin2hex(random_bytes(32));
            try {
                $registration=DB::transaction(function() use($eventId,$data,$token){
                    $event=Event::whereKey($eventId)->lockForUpdate()->firstOrFail();
                    $this->assertOpen($event);
                    if($event->registrations()->active()->where('email',$data['email'])->lockForUpdate()->first(['id'])) throw ValidationException::withMessages(['email'=>'An active registration already exists for this email.']);
                    $count=$event->confirmedRegistrations()->count();
                    $r=new Registration($data); $r->event_id=$event->id;
                    $r->status=$count<$event->capacity?RegistrationStatus::Confirmed:RegistrationStatus::Waitlisted;
                    $r->cancel_token_hash=hash('sha256',$token); $r->save(); return $r;
                },3);
                return ['registration'=>$registration,'token'=>$token];
            } catch(UniqueConstraintViolationException $e) {
                // Retry only the vanishingly unlikely token collision, never hide active-email failures.
                if(!str_contains($e->getMessage(),'cancel_token_hash') || $attempt===2) throw $e;
            }
        }
        throw new \RuntimeException('Unable to generate credential.');
    }
    public function findByToken(#[\SensitiveParameter] string $token): Registration
    {
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/D',$token)===1,404);
        return Registration::where('cancel_token_hash',hash('sha256',$token))->firstOrFail();
    }
    public function cancel(#[\SensitiveParameter] string $token): Registration
    {
        $identity=$this->findByToken($token);
        return DB::transaction(function() use($identity,$token){
            $event=Event::whereKey($identity->event_id)->lockForUpdate()->firstOrFail();
            $r=Registration::whereKey($identity->id)->where('event_id',$event->id)->where('cancel_token_hash',hash('sha256',$token))->lockForUpdate()->firstOrFail();
            if($r->status===RegistrationStatus::Cancelled) return $r;
            $this->assertOpen($event);
            $wasConfirmed=$r->status===RegistrationStatus::Confirmed;
            $r->status=RegistrationStatus::Cancelled; $r->cancelled_at=now(); $r->save();
            if($wasConfirmed) {
                $next=$event->waitlistedRegistrations()->lockForUpdate()->first();
                if($next) { $next->status=RegistrationStatus::Confirmed; $next->save(); }
            }
            return $r;
        },3);
    }
    public function updateEvent(int $eventId, array $data): Event
    {
        return DB::transaction(function () use ($eventId, $data) {
            $event=Event::whereKey($eventId)->lockForUpdate()->firstOrFail();
            if(now()->greaterThanOrEqualTo($event->starts_at)) throw ValidationException::withMessages(['event'=>'Started events cannot be edited.']);
            $confirmed=$event->confirmedRegistrations()->count();
            if($data['capacity']<$confirmed) throw ValidationException::withMessages(['capacity'=>'Capacity cannot be lower than the confirmed attendee count.']);
            $oldCapacity=$event->capacity;
            $event->fill($data)->save();
            if($event->capacity>$oldCapacity) {
                $available=$event->capacity-$confirmed;
                foreach($event->waitlistedRegistrations()->lockForUpdate()->limit($available)->get() as $registration) {
                    $registration->status=RegistrationStatus::Confirmed;
                    $registration->save();
                }
            }
            return $event;
        },3);
    }
    public function position(Registration $r): ?int
    {
        return $r->status===RegistrationStatus::Waitlisted ? Registration::where('event_id',$r->event_id)->waitlisted()->where('id','<',$r->id)->count()+1 : null;
    }
    private function assertOpen(Event $event): void { if(now()->greaterThanOrEqualTo($event->starts_at)) throw ValidationException::withMessages(['event'=>'Registration is closed.']); }
}
