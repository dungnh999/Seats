<?php
namespace Database\Seeders;
use App\Models\{Event,Registration};
use App\Enums\RegistrationStatus;
use App\Services\RegistrationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder
{
    public function run(): void {
        // Keep seed state in persistent storage, never in migration batch history.
        $directory=storage_path('app');
        if(!is_dir($directory) && !mkdir($directory,0755,true) && !is_dir($directory)) throw new \RuntimeException('Cannot create seed state directory.');
        $lock=fopen($directory.'/demo-seed.lock','c');
        if($lock===false || !flock($lock,LOCK_EX)) throw new \RuntimeException('Cannot acquire seed lock.');
        try {
            $marker=$directory.'/demo-seed-v1.complete';
            if(is_file($marker)) return;
            DB::transaction(function(){
            // Safely retire only the old synthetic marker; preserve all real migrations.
            if(DB::table('migrations')->where('migration','seats_demo_seed_v1')->exists()) {
                DB::table('migrations')->where('migration','seats_demo_seed_v1')->delete();
                return;
            }
            if(!Event::exists()) {
                $service=app(RegistrationService::class);
                $open=Event::create(['title'=>'Community meetup','starts_at'=>now()->addDays(10),'capacity'=>10]);
                $full=Event::create(['title'=>'Small workshop','starts_at'=>now()->addDays(12),'capacity'=>1]);
                $past=Event::create(['title'=>'Previous meetup','starts_at'=>now()->addDays(1),'capacity'=>3]);
                $service->register($open->id,'Alex Demo','alex@example.test');
                $service->register($full->id,'Sam Demo','sam@example.test');
                $service->register($full->id,'Taylor Demo','taylor@example.test');
                $cancelled=$service->register($open->id,'Robin Demo','robin@example.test');
                $service->cancel($cancelled['token']);
                $service->register($past->id,'Jamie Demo','jamie@example.test');
                $past->starts_at=now()->subDay(); $past->save();
            }
            });
            if(file_put_contents($marker,"Seed initialization completed.\n",LOCK_EX)===false) throw new \RuntimeException('Cannot persist seed marker.');
        } finally { flock($lock,LOCK_UN); fclose($lock); }
    }
}
