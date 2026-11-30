<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        Schema::create('study_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('subject',30);
            $table->string('title',160);
            $table->string('description',500)->nullable();
            $table->text('notes');
            $table->string('video_id',11)->nullable();
            $table->string('video_credit',160)->nullable();
            $table->string('image_url',2048)->nullable();
            $table->string('image_alt',250)->nullable();
            $table->json('cards');
            $table->json('exercises');
            $table->timestamps();
        });
        $lessons=json_decode(file_get_contents(database_path('seeders/data/study_lessons.json')),true,512,JSON_THROW_ON_ERROR);
        foreach($lessons as $lesson) {
            $lesson['cards']=json_encode($lesson['cards'],JSON_UNESCAPED_UNICODE);
            $lesson['exercises']=json_encode($lesson['exercises'],JSON_UNESCAPED_UNICODE);
            DB::table('study_lessons')->insert($lesson+['created_at'=>now(),'updated_at'=>now()]);
        }
    }
    public function down(): void { Schema::dropIfExists('study_lessons'); }
};
