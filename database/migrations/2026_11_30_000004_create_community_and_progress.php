<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('cojud_profiles',function(Blueprint $t){$t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();$t->string('avatar',12)->default('🎮');$t->text('bio')->nullable();$t->timestamps();});
  Schema::create('quiz_reviews',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('quiz_id')->constrained()->cascadeOnDelete();$t->unsignedTinyInteger('rating');$t->string('comment',500)->nullable();$t->timestamps();$t->unique(['user_id','quiz_id']);});
  Schema::create('content_reports',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('quiz_id')->constrained()->cascadeOnDelete();$t->string('reason',500);$t->string('status',20)->default('pending');$t->timestamps();$t->unique(['user_id','quiz_id']);});
  Schema::create('study_progress',function(Blueprint $t){$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->foreignId('study_lesson_id')->constrained()->cascadeOnDelete();$t->unsignedBigInteger('lesson_version');$t->json('completed');$t->unsignedTinyInteger('percentage')->default(0);$t->timestamps();$t->primary(['user_id','study_lesson_id']);});
 }
 public function down(): void {foreach(['study_progress','content_reports','quiz_reviews','cojud_profiles'] as $table)Schema::dropIfExists($table);}
};
