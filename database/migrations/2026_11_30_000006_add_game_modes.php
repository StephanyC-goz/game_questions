<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('game_rooms',function(Blueprint $t){$t->string('mode',20)->default('classic');$t->boolean('powers_enabled')->default(false);});
  Schema::table('game_participants',function(Blueprint $t){$t->string('team',12)->nullable();$t->boolean('double_used')->default(false);$t->boolean('kicked')->default(false);$t->string('reaction',12)->nullable();});
 }
 public function down(): void {
  Schema::table('game_participants',fn(Blueprint $t)=>$t->dropColumn(['team','double_used','kicked','reaction']));
  Schema::table('game_rooms',fn(Blueprint $t)=>$t->dropColumn(['mode','powers_enabled']));
 }
};