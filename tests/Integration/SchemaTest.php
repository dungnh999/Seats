<?php
namespace Tests\Integration;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class SchemaTest extends TestCase
{
    public function test_mysql_schema_contains_generated_column_indexes_and_checks(): void {
        $row=DB::selectOne('SHOW CREATE TABLE registrations'); $ddl=array_values((array)$row)[1];
        $this->assertStringContainsString('GENERATED ALWAYS',$ddl);
        foreach(['registrations_status_check','registrations_cancellation_check','registrations_event_id_active_email_unique','registrations_cancel_token_hash_unique','registrations_event_id_status_id_index'] as $name) $this->assertStringContainsString($name,$ddl);
        $this->assertStringContainsString('events_capacity_check',array_values((array)DB::selectOne('SHOW CREATE TABLE events'))[1]);
        fwrite(STDOUT,"\nMySQL ".DB::selectOne('SELECT VERSION() AS version')->version.' / '.DB::selectOne('SELECT @@transaction_isolation AS isolation')->isolation."\n");
    }
    public function test_database_rejects_invalid_states_and_duplicate_active_email(): void {
        $event=$this->event(); $a=app(RegistrationService::class)->register($event->id,'A','a@example.test');
        $base=$a['registration']->getRawOriginal(); unset($base['id'],$base['active_email']);
        $mutations=[['status'=>'unknown','email'=>'other@example.test'],['status'=>'cancelled'],['event_id'=>999999999],[]];
        foreach($mutations as $index=>$changes) {
            $data=array_replace($base,['cancel_token_hash'=>hash('sha256','constraint-'.$index)],$changes);
            try { DB::table('registrations')->insert($data); $this->fail('Invalid state accepted'); } catch(QueryException) { $this->addToAssertionCount(1); }
        }
        try { DB::table('events')->where('id',$event->id)->update(['capacity'=>0]); $this->fail('Invalid capacity accepted'); } catch(QueryException) { $this->addToAssertionCount(1); }
        try { DB::table('events')->where('id',$event->id)->delete(); $this->fail('Referenced event deleted'); } catch(QueryException) { $this->addToAssertionCount(1); }
    }
}
