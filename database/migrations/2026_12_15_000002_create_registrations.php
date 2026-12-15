<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
    public function up(): void {
        Schema::create('registrations',function(Blueprint $t){
            $t->id(); $t->foreignId('event_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $t->string('name',120); $t->string('email',254)->charset('ascii')->collation('ascii_bin');
            $t->string('status',16)->charset('ascii')->collation('ascii_bin');
            $t->char('cancel_token_hash',64)->charset('ascii')->collation('ascii_bin')->unique();
            $t->string('active_email',254)->charset('ascii')->collation('ascii_bin')->nullable()->storedAs("CASE WHEN status IN ('confirmed','waitlisted') THEN email ELSE NULL END");
            $t->dateTime('cancelled_at',6)->nullable(); $t->dateTime('created_at',6); $t->dateTime('updated_at',6);
            $t->unique(['event_id','active_email']); $t->index(['event_id','status','id']);
        });
        DB::statement("ALTER TABLE registrations ADD CONSTRAINT registrations_status_check CHECK (status IN ('confirmed','waitlisted','cancelled'))");
        DB::statement("ALTER TABLE registrations ADD CONSTRAINT registrations_cancellation_check CHECK ((status = 'cancelled' AND cancelled_at IS NOT NULL) OR (status IN ('confirmed','waitlisted') AND cancelled_at IS NULL))");
    }
    public function down(): void { Schema::dropIfExists('registrations'); }
};
