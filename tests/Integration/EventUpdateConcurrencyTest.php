<?php
namespace Tests\Integration;
use App\Enums\RegistrationStatus as Status;
use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class EventUpdateConcurrencyTest extends TestCase
{
    public function test_capacity_update_serializes_with_registration(): void { $this->race('register'); }
    public function test_capacity_update_serializes_with_cancellation(): void { $this->race('cancel'); }
    private function race(string $operation): void {
        $e=$this->event(); $service=app(RegistrationService::class);
        $a=$service->register($e->id,'A','a@example.test'); $b=$service->register($e->id,'B','b@example.test');
        $dir=sys_get_temp_dir().'/seats-edit-race-'.bin2hex(random_bytes(8)); mkdir($dir); $process=null; $pipes=[];
        try {
            DB::beginTransaction(); Event::whereKey($e->id)->lockForUpdate()->firstOrFail();
            $process=proc_open([PHP_BINARY,base_path('tests/Support/edit-race-worker.php'),(string)$e->id,$operation,$dir,$a['token']],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,base_path());
            if(!is_resource($process)) throw new \RuntimeException('Cannot launch worker'); fclose($pipes[0]); unset($pipes[0]);
            $this->awaitFile($dir.'/blocked'); $this->assertFileDoesNotExist($dir.'/done');
            $service->updateEvent($e->id,['title'=>'Updated','starts_at'=>now()->addDays(2),'capacity'=>2]);
            DB::commit(); touch($dir.'/release'); $this->awaitFile($dir.'/done');
            $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); $pipes=[];
            $exit=proc_close($process); $process=null; $this->assertSame(0,$exit,$stderr);
            $this->assertSame(2,$e->fresh()->capacity); $this->assertSame(Status::Confirmed,$b['registration']->fresh()->status);
            if($operation==='register') { $this->assertSame(2,$e->confirmedRegistrations()->count()); $this->assertSame(1,$e->waitlistedRegistrations()->count()); }
            else { $this->assertSame(Status::Cancelled,$a['registration']->fresh()->status); $this->assertSame(1,$e->confirmedRegistrations()->count()); }
        } finally {
            if(DB::transactionLevel()>0) DB::rollBack(); touch($dir.'/release');
            if(is_resource($process)) { proc_terminate($process); foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe); proc_close($process); }
            foreach(glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
    private function awaitFile(string $path): void { $deadline=microtime(true)+15; while(!is_file($path)) { if(microtime(true)>$deadline) throw new \RuntimeException('Barrier timed out'); usleep(10000); } }
}
