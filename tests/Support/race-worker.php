<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(config('database.connections.mysql.database')!=='seats_test') throw new RuntimeException('Unsafe test DB');
[$script,$event,$role,$dir]=$argv;
$db=Illuminate\Support\Facades\DB::connection();
if($role==='first') {
    $db->beginTransaction(); App\Models\Event::whereKey($event)->lockForUpdate()->firstOrFail(); touch($dir.'/locked');
    $deadline=microtime(true)+15; while(!is_file($dir.'/release')) { if(microtime(true)>$deadline) throw new RuntimeException('Barrier timeout'); usleep(10000); }
} else {
    $db->statement('SET SESSION innodb_lock_wait_timeout = 1');
    try {
        app(App\Services\RegistrationService::class)->register((int)$event,$role,$role.'@example.test');
        throw new RuntimeException('Mutation completed while the event lock was held.');
    } catch(Illuminate\Database\QueryException $error) {
        if((int)($error->errorInfo[1] ?? 0)!==1205) throw $error;
        touch($dir.'/blocked');
    }
    $deadline=microtime(true)+15;
    while(!is_file($dir.'/release')) { if(microtime(true)>$deadline) throw new RuntimeException('Release timeout'); usleep(10000); }
    $db->statement('SET SESSION innodb_lock_wait_timeout = 10');
}
app(App\Services\RegistrationService::class)->register((int)$event,$role,$role.'@example.test');
if($role==='first') $db->commit();
touch($dir.'/'.$role.'.done');
