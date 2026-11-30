<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscoverCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_filters_and_excludes_unshared_content(): void
    {
        $this->withoutVite();
        $this->seed();
        $quiz=Quiz::where('title','Evaluación de Sistemas Operativos')->firstOrFail();
        $this->get(route('discover',['category'=>'tecnologia','q'=>'Linux']))->assertOk()->assertSee($quiz->title);
        $this->get(route('discover',['category'=>'matematica']))->assertOk()->assertDontSee($quiz->title);
        $quiz->update(['is_template'=>false,'is_listed'=>false]);
        $this->get(route('discover'))->assertOk()->assertDontSee($quiz->title);
        $this->get(route('discover.show',$quiz))->assertNotFound();
        $quiz->update(['is_listed'=>true,'is_published'=>false]);
        $this->get(route('discover.show',$quiz))->assertNotFound();
    }

    public function test_favorites_can_be_saved_and_removed(): void
    {
        $this->withoutVite();
        $this->seed();
        $quiz=Quiz::where('title','Evaluación de Sistemas Operativos')->firstOrFail();
        $user=User::factory()->create();
        $this->actingAs($user)->post(route('discover.favorite',$quiz),['saved'=>1])->assertRedirect();
        $this->assertDatabaseHas('quiz_favorites',['user_id'=>$user->id,'quiz_id'=>$quiz->id]);
        $this->get(route('discover',['saved'=>1]))->assertOk()->assertSee($quiz->title);
        $this->post(route('discover.favorite',$quiz),['saved'=>0])->assertRedirect();
        $this->assertDatabaseMissing('quiz_favorites',['user_id'=>$user->id,'quiz_id'=>$quiz->id]);
    }
}
