<?php
namespace Tests\Feature;

use App\Models\Event;
use App\Services\RegistrationService;
use Tests\TestCase;

class JourneySeparationTest extends TestCase
{
    public function test_create_redirects_to_organizer_and_shared_link_is_public(): void
    {
        $this->post('/events', ['title'=>'Journey review','date'=>now()->addDays(3)->format('Y-m-d'),'time'=>'14:00','capacity'=>2])
            ->assertRedirect(route('organizer.events.show', Event::firstOrFail()));
        $event=Event::firstOrFail();
        $this->get('/')->assertOk()->assertSee(route('organizer.events.show',$event), false);
        $this->get(route('organizer.events.show',$event))->assertOk()
            ->assertSee('Create event')->assertSee('Back to events')
            ->assertSee('Preview public registration page')
            ->assertSee('value="'.route('events.show',$event).'"',false)
            ->assertDontSee('data-modal-trigger',false);
    }

    public function test_attendee_pages_have_no_organizer_navigation_or_private_link_exposure(): void
    {
        $event=$this->event();
        $result=app(RegistrationService::class)->register($event->id,'Guest','journey@example.test');
        foreach ([route('events.show',$event), route('registrations.show',['token'=>$result['token']])] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Create event')->assertDontSee('Back to events')
                ->assertDontSee('href="'.route('events.index').'"',false)
                ->assertDontSee('/organizer/events/',false)->assertDontSee('Main navigation');
        }
        $this->get(route('events.show',$event))->assertDontSee($result['token'])
            ->assertDontSee($result['registration']->cancel_token_hash)->assertDontSee('journey@example.test');
        $this->get(route('registrations.show',['token'=>$result['token']]))->assertSee('Each event has its own private management link');
    }
}
