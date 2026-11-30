<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('cojud_wallets',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();$t->unsignedInteger('coins')->default(0);$t->string('equipped',30)->nullable();});
  Schema::create('cojud_claims',function(Blueprint $t){$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->date('day');$t->string('mission',30);$t->primary(['user_id','day','mission']);});
  Schema::create('cojud_items',function(Blueprint $t){$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('item',30);$t->primary(['user_id','item']);});
  Schema::create('cojud_classes',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('name',100);$t->string('code',24)->unique();$t->timestamps();});
  Schema::create('cojud_class_members',function(Blueprint $t){$t->foreignId('class_id')->constrained('cojud_classes')->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->primary(['class_id','user_id']);});
  Schema::create('cojud_assignments',function(Blueprint $t){$t->id();$t->foreignId('class_id')->constrained('cojud_classes')->cascadeOnDelete();$t->foreignId('quiz_id')->constrained()->cascadeOnDelete();$t->string('title',160);$t->date('due')->nullable();$t->timestamps();});
  Schema::create('cojud_notes',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();$t->text('body');$t->timestamps();});
 }
 public function down():void {foreach(['cojud_notes','cojud_assignments','cojud_class_members','cojud_classes','cojud_items','cojud_claims','cojud_wallets'] as $t)Schema::dropIfExists($t);}
};