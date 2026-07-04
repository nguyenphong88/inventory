<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('warranty_cases',function(Blueprint $table):void{$table->string('provider_outcome',40)->nullable()->after('external_partner_id');$table->unsignedBigInteger('provider_compensation_amount')->default(0)->after('provider_outcome');$table->text('provider_note')->nullable()->after('provider_compensation_amount');});}
 public function down(): void {Schema::table('warranty_cases',fn(Blueprint $table)=>$table->dropColumn(['provider_outcome','provider_compensation_amount','provider_note']));}
};
