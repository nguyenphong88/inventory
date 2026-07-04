<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up():void{Schema::table('users',fn(Blueprint $t)=>$t->string('active_session_id')->nullable()->index());} public function down():void{Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('active_session_id'));} };
