<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Quiz;
use App\Models\GameRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class StudentFeaturesTest extends TestCase {
 use RefreshDatabase;
 public function test_classroom_requires_membership():void {
  $this->withoutVite();
  $owner=User::factory()->create();$other=User::factory()->create();
  $this->actingAs($owner)->post(route('student.createClass'),['name'=>'Redes'])->assertRedirect();
  $class=DB::table('cojud_classes')->first();
  $this->actingAs($other)->get(route('student.class',$class->id))->assertNotFound();
  $this->post(route('student.joinClass'),['code'=>$class->code])->assertRedirect();
  $this->get(route('student.class',$class->id))->assertOk()->assertSee('Redes');
  $this->post(route('student.assign',$class->id),[])->assertForbidden();
 }
 public function test_store_rejects_unearned_purchases_and_equipping():void {
  $this->actingAs(User::factory()->create())->post(route('student.buy','gold'))->assertSessionHasErrors('coins');
  $this->post(route('student.equip','gold'))->assertForbidden();
  $this->post(route('student.claim','correct'))->assertStatus(422);
 }
 public function test_duel_enforces_two_places_and_requires_two_players_to_start():void {
  $this->seed();
  $quiz=Quiz::where('is_template',true)->where('is_published',true)->firstOrFail();
  $owner=User::where('role','admin')->firstOrFail();
  $this->actingAs($owner)->post(route('rooms.store'),['quiz_id'=>$quiz->id,'title'=>'Duelo','visibility'=>'private','max_players'=>50,'mode'=>'duel'])->assertRedirect();
  $room=GameRoom::where('title','Duelo')->firstOrFail();
  $this->assertEquals(2,$room->max_players);
  $this->postJson(route('rooms.start',$room->code))->assertUnprocessable();
 }
}
