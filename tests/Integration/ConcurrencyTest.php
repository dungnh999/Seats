<?php
namespace Tests\Integration;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class ConcurrencyTest extends TestCase
{
    public function test_two_mysql_processes_compete_for_last_seat(): void {
        $e=$this->event(); $dir=sys_get_temp_dir().'/seats-race-'.bin2hex(random_bytes(8)); mkdir($dir);
        $workers=[];
        try {
            $workers[]=$this->worker($e->id,'first',$dir);
            $this->awaitFile($dir.'/locked');
            $workers[]=$this->worker($e->id,'second',$dir);
            // This marker is emitted only after MySQL rejects a service mutation
            // with ER_LOCK_WAIT_TIMEOUT while worker one owns the event lock.
            $this->awaitFile($dir.'/blocked');
            $this->assertFileDoesNotExist($dir.'/second.done');
            $this->assertSame(0,$e->registrations()->count());
            touch($dir.'/release');
            $this->awaitFile($dir.'/first.done'); $this->awaitFile($dir.'/second.done');
            foreach($workers as $index=>[$process,$pipes]) {
                $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
                $exitCode=proc_close($process); unset($workers[$index]);
                $this->assertSame(0,$exitCode,$stderr);
            }
            $workers=[];
            $this->assertSame(1,$e->confirmedRegistrations()->count()); $this->assertSame(1,$e->waitlistedRegistrations()->count());
            $this->assertSame('mysql',DB::connection()->getDriverName());
        } finally {
            touch($dir.'/release');
            foreach($workers as [$process,$pipes]) { proc_terminate($process); foreach($pipes as $pipe) if(is_resource($pipe)) fclose($pipe); proc_close($process); }
            foreach(glob($dir.'/*') as $file) unlink($file); rmdir($dir);
        }
    }
    private function worker(int $event,string $role,string $dir): array {
        $process=proc_open([PHP_BINARY,base_path('tests/Support/race-worker.php'),(string)$event,$role,$dir],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,base_path());
        if(!is_resource($process)) throw new \RuntimeException('Cannot launch worker'); fclose($pipes[0]); unset($pipes[0]); return [$process,$pipes];
    }
    private function awaitFile(string $file): void {
        $deadline=microtime(true)+15; while(!is_file($file)) { if(microtime(true)>$deadline) throw new \RuntimeException('Barrier timed out: '.basename($file)); usleep(10000); }
    }
}
