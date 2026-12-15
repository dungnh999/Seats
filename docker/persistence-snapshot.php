<?php
// Run through stdin: docker compose exec -T app php < docker/persistence-snapshot.php
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
if(config('database.connections.mysql.database')!=='seats') throw new RuntimeException('Expected application database seats.');
if(config('app.debug')!==false) throw new RuntimeException('APP_DEBUG must be false.');
if(!config('app.key') || !config('database.connections.mysql.password')) throw new RuntimeException('Runtime credentials are missing.');
$zone=DB::selectOne('SELECT @@session.time_zone AS timezone')->timezone;
if(config('app.timezone')!=='UTC' || $zone!=='+00:00' || config('app.display_timezone')!=='Asia/Ho_Chi_Minh') throw new RuntimeException('Application connection timezone is not the approved UTC configuration.');
$state=['key_fingerprint'=>hash('sha256',(string)config('app.key')),'credential_fingerprint'=>hash('sha256',(string)config('database.connections.mysql.password'))];
foreach(['events','registrations','migrations'] as $table) {
    $rows=DB::table($table)->orderBy('id')->get();
    $state[$table]=['count'=>$rows->count(),'fingerprint'=>hash('sha256',$rows->toJson())];
}
$state['seed_marker']=is_file(storage_path('app/demo-seed-v1.complete'));
$state['legacy_seed_rows']=DB::table('migrations')->where('migration','seats_demo_seed_v1')->count();
if(!$state['seed_marker'] || $state['legacy_seed_rows']!==0) throw new RuntimeException('Seed marker/migration history requires review.');
// Fingerprints are compared privately by the caller; no raw keys or records.
echo json_encode($state,JSON_THROW_ON_ERROR);
