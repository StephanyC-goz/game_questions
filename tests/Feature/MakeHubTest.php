<?php
namespace Tests\Feature;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeHubTest extends TestCase {
    use RefreshDatabase;
    public function test_creating_a_draft_and_publishing_requires_valid_questions():void {
        $this->withoutVite();
        $owner=User::factory()->create();
        $data=['title'=>'Reto de prueba','description'=>'','category'=>'general','level'=>'general','audience'=>'todos','tags'=>'','time_limit_seconds'=>20,'randomize_questions'=>true,'randomize_answers'=>true,'is_listed'=>true,'is_published'=>false,'questions'=>[['text'=>'¿2+2?','type'=>'single_choice','points'=>1000,'options'=>['4','5'],'correct'=>[0]]]];
        $this->actingAs($owner)->get(route('make.editor',['starter'=>'mates']))->assertOk();
        $this->post(route('make.save'),['payload'=>json_encode($data)])->assertRedirect();
        $quiz=Quiz::where('title','Reto de prueba')->firstOrFail();
        $this->assertFalse($quiz->is_published);
        $this->assertSame(1,$quiz->questions()->count());
        $data['is_published']=true;
        $this->put(route('make.update',$quiz),['payload'=>json_encode($data)])->assertRedirect();
        $this->assertTrue($quiz->fresh()->is_published);
        $this->actingAs(User::factory()->create())->get(route('make.edit',$quiz))->assertNotFound();
    }
    public function test_generation_without_consent_is_rejected():void {
        $this->actingAs(User::factory()->create())->postJson(route('make.generate'),['topic'=>'Matemática','count'=>3])->assertUnprocessable();
    }
}
