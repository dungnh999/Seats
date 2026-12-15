<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\{DB,Artisan,Cache};
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void {
        parent::setUp();
        if(config('database.connections.mysql.database')!=='seats_test' || DB::connection()->getDriverName()!=='mysql') throw new \RuntimeException('Tests require the dedicated MySQL seats_test database.');
        Artisan::call('migrate',['--force'=>true]);
        DB::table('registrations')->delete(); DB::table('events')->delete(); Cache::flush();
    }
    protected function event(int $capacity=1): \App\Models\Event { return \App\Models\Event::create(['title'=>'Test event','starts_at'=>now()->addDay(),'capacity'=>$capacity]); }
}
