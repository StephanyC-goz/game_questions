<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Quiz;
use App\Models\StudyLesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CommunityTest extends TestCase {
 use RefreshDatabase;
 public function test_progress_and_profile_are_private():void {
  $this->withoutVite();
  $owner=User::factory()->create();$other=User::factory()->create();
  $lesson=StudyLesson::whereNull('user_id')->firstOrFail();
  $this->actingAs($owner)->postJson(route('study.progress',$lesson),['version'=>$lesson->updated_at->timestamp,'completed'=>['reading','unknown']])->assertOk();
  $this->assertDatabaseHas('study_progress',['user_id'=>$owner->id,'study_lesson_id'=>$lesson->id]);
  $this->get(route('profile'))->assertOk();
  $this->actingAs($other)->get(route('profile'))->assertOk()->assertDontSee($lesson->title);
  $this->get(route('community.admin'))->assertForbidden();
 }
 public function test_review_and_moderation():void {
  $this->withoutVite();$this->seed();
  $quiz=Quiz::where('is_template',true)->firstOrFail();$user=User::factory()->create();
  $this->actingAs($user)->post(route('community.review',$quiz),['rating'=>5])->assertRedirect();
  $this->assertDatabaseHas('quiz_reviews',['quiz_id'=>$quiz->id,'rating'=>5]);
  $this->post(route('community.report',$quiz),['reason'=>'Revisar contenido'])->assertRedirect();
  $id=\Illuminate\Support\Facades\DB::table('content_reports')->where('quiz_id',$quiz->id)->value('id');
  $this->post(route('community.moderate',$id),['action'=>'unpublish'])->assertForbidden();
  $admin=User::where('role','admin')->firstOrFail();
  $this->actingAs($admin)->post(route('community.moderate',$id),['action'=>'unpublish'])->assertRedirect();
  $this->assertFalse($quiz->fresh()->is_published);
 }
}
