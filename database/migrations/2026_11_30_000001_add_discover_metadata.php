<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->string('category', 40)->default('general');
            $table->string('level', 20)->default('general');
            $table->string('audience', 30)->default('todos');
            $table->string('tags', 255)->nullable();
            $table->boolean('is_listed')->default(false);
            $table->index(['is_published','is_listed','category']);
        });
        DB::table('quizzes')->where('is_template', true)->where('title','Evaluación de Sistemas Operativos')->update([
            'category'=>'tecnologia','tags'=>'sistemas operativos, linux, windows','is_listed'=>true,
        ]);
        Schema::create('quiz_favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id','quiz_id']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('quiz_favorites');
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropIndex(['is_published','is_listed','category']);
            $table->dropColumn(['category','level','audience','tags','is_listed']);
        });
    }
};
