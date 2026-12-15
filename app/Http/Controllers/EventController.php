<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreEventRequest;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
class EventController extends Controller
{
    public function index() { return view('events.index',['events'=>Event::withCount(['confirmedRegistrations','waitlistedRegistrations'])->orderBy('starts_at')->orderBy('id')->paginate(12)]); }
    public function create() { return view('events.create'); }
    public function store(StoreEventRequest $request) { $event=Event::create(['title'=>$request->validated('title'),'capacity'=>$request->validated('capacity'),'starts_at'=>$request->startsAt()]); return redirect()->route('organizer.events.show',$event); }
    public function edit(int $event) {
        $event=Event::withCount(['confirmedRegistrations','waitlistedRegistrations'])->findOrFail($event);
        if(now()->greaterThanOrEqualTo($event->starts_at)) return redirect()->route('organizer.events.show',$event)->withErrors(['event'=>'Started events cannot be edited.']);
        return view('events.edit',compact('event'));
    }
    public function update(StoreEventRequest $request, int $event, \App\Services\RegistrationService $service) {
        $service->updateEvent($event, ['title'=>$request->validated('title'),'starts_at'=>$request->startsAt(),'capacity'=>(int)$request->validated('capacity')]);
        return redirect()->route('organizer.events.show',$event)->with('success','Event updated successfully.');
    }
    public function show(int $event) { return $this->detail($event, false); }
    public function organizerShow(int $event) { return $this->detail($event, true); }
    private function detail(int $event, bool $organizer) {
        $data=DB::transaction(function() use($event){
            $e=Event::withCount(['confirmedRegistrations','waitlistedRegistrations'])->findOrFail($event);
            return ['event'=>$e,'confirmed'=>$e->confirmedRegistrations()->orderBy('id')->get(['id','event_id','name','status']),'waitlist'=>$e->waitlistedRegistrations()->get(['id','event_id','name','status'])];
        });
        return view('events.show',$data+['organizer'=>$organizer]);
    }
}
