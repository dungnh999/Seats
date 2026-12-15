<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
    public function up(): void {
        Schema::create('events',function(Blueprint $t){ $t->id(); $t->string('title'); $t->dateTime('starts_at',6); $t->unsignedInteger('capacity'); $t->dateTime('created_at',6); $t->dateTime('updated_at',6); $t->index(['starts_at','id']); });
        DB::statement('ALTER TABLE events ADD CONSTRAINT events_capacity_check CHECK (capacity BETWEEN 1 AND 10000)');
    }
    public function down(): void { Schema::dropIfExists('events'); }
};
