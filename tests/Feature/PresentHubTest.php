<?php
namespace Tests\Feature;
use App\Models\Presentation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PresentHubTest extends TestCase {
    use RefreshDatabase;
    public function test_presentations_are_private_and_editable():void {
        $this->withoutVite();
        $owner=User::factory()->create();$other=User::factory()->create();
        $this->actingAs($owner)->post(route('present.store'),['title'=>'Mi clase','slides'=>[['title'=>'Introducción','body'=>'Contenido','theme'=>'purple']]])->assertRedirect();
        $p=Presentation::where('title','Mi clase')->firstOrFail();
        $this->get(route('present.show',$p))->assertOk();
        $this->put(route('present.update',$p),['title'=>'Clase editada','slides'=>[['title'=>'Tema nuevo','body'=>'Contenido','theme'=>'blue']]])->assertRedirect();
        $this->assertDatabaseHas('presentations',['id'=>$p->id,'title'=>'Clase editada']);
        $this->actingAs($other)->get(route('present.show',$p))->assertNotFound();
        $this->get(route('present.edit',$p))->assertNotFound();
        $this->get(route('present.pdf',$p))->assertNotFound();
        $this->delete(route('present.destroy',$p))->assertNotFound();
        $this->get(route('present'))->assertOk()->assertDontSee('Clase editada');
    }
    public function test_empty_presentation_is_rejected():void {
        $this->actingAs(User::factory()->create())->post(route('present.store'),['title'=>'Vacía','slides'=>[]])->assertSessionHasErrors('slides');
    }
}
