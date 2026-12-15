<?php
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use App\Models\Event;
use App\Models\Registration;
function check(bool $condition,string $label): void {
    if(!$condition) throw new RuntimeException('FAIL: '.$label);
    echo 'PASS: '.$label."\n";
}
check(DB::connection()->getDatabaseName()==='seats','fresh application database');
check((bool)config('app.key') && (bool)config('database.connections.mysql.password'),'generated runtime credentials present (not printed)');
check(config('app.debug')===false,'debug disabled');
$test=config('database.connections.mysql'); $test['database']='seats_test';
config(['database.connections.qa_test'=>$test]);
check((bool)DB::connection('qa_test')->selectOne('SELECT 1 AS ok')->ok,'fresh test database and app-user grants');
check(DB::table('migrations')->whereIn('migration',['2026_12_15_000001_create_events','2026_12_15_000002_create_registrations'])->count()===2,'both business migrations');
check(Event::count()===3 && Registration::count()===5,'fresh demo seed counts (3 events, 5 registrations)');
check(Registration::confirmed()->exists() && Registration::waitlisted()->exists() && Registration::where('status','cancelled')->exists(),'all demo registration states');
check(Event::where('starts_at','<=',now())->exists(),'past demo event');
check(is_file(storage_path('app/demo-seed-v1.complete')),'persistent seed marker');
check(is_file(public_path('build/manifest.json')),'built frontend assets');
check(config('app.timezone')==='UTC' && DB::selectOne('SELECT @@session.time_zone AS zone')->zone==='+00:00','UTC app and MySQL session');
