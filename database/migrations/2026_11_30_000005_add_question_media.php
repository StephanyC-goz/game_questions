<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::table('questions',function(Blueprint $t){$t->string('media_url',2048)->nullable();$t->string('media_type',12)->nullable();$t->string('media_alt',200)->nullable();});}
 public function down(): void {Schema::table('questions',fn(Blueprint $t)=>$t->dropColumn(['media_url','media_type','media_alt']));}
};
