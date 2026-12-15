<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreRegistrationRequest;
use App\Services\RegistrationService;
use Illuminate\Support\Facades\DB;
class RegistrationController extends Controller
{
    public function __construct(private RegistrationService $service) {}
    public function store(StoreRegistrationRequest $request,int $event) {
        $result=$this->service->register($event,$request->validated('name'),$request->validated('email'));
        return redirect()->route('registrations.show',['token'=>$result['token']]);
    }
    public function show(#[\SensitiveParameter] string $token) {
        $data=DB::transaction(function() use($token){ $r=$this->service->findByToken($token)->load('event'); return ['registration'=>$r,'position'=>$this->service->position($r),'token'=>$token]; });
        return view('registrations.show',$data);
    }
    public function cancel(#[\SensitiveParameter] string $token) { $this->service->cancel($token); return redirect()->route('registrations.show',['token'=>$token]); }
}
