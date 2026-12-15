<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php'; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(config('database.connections.mysql.database')!=='seats_test') throw new RuntimeException('Unsafe test DB');
[$script,$event,$operation,$dir,$token]=$argv; $db=Illuminate\Support\Facades\DB::connection();
$service=app(App\Services\RegistrationService::class);
$db->statement('SET SESSION innodb_lock_wait_timeout = 1');
$action=match($operation) {
    'register'=>fn()=>$service->register((int)$event,'Race','race@example.test'),
    'cancel'=>fn()=>$service->cancel($token),
    default=>throw new RuntimeException('Invalid operation'),
};
try { $action(); throw new RuntimeException('Mutation completed while event was locked'); }
catch(Illuminate\Database\QueryException $error) { if((int)($error->errorInfo[1] ?? 0)!==1205) throw $error; touch($dir.'/blocked'); }
$deadline=microtime(true)+15; while(!is_file($dir.'/release')) { if(microtime(true)>$deadline) throw new RuntimeException('Barrier timeout'); usleep(10000); }
$db->statement('SET SESSION innodb_lock_wait_timeout = 10'); $action(); touch($dir.'/done');
