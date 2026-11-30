<?php
namespace Tests\Feature;
use App\Models\StudyLesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_has_seeded_lessons_and_subject_filter(): void
    {
        $this->withoutVite();
        $this->assertSame(8,StudyLesson::whereNull('user_id')->count());
        $this->get(route('study',['subject'=>'matematica']))->assertOk()
            ->assertSee('Ecuaciones de primer grado')->assertDontSee('Variables y operaciones en Python');
        $this->get(route('study',['format'=>'video']))->assertOk()->assertSee('Variables y operaciones en Python');
    }

    public function test_personal_lessons_are_private_and_owner_can_edit(): void
    {
        $this->withoutVite();
        $owner=User::factory()->create();
        $other=User::factory()->create();
        $this->actingAs($owner)->post(route('study.store'),[
            'title'=>'Mi material privado','subject'=>'otros','notes'=>'Mis apuntes',
            'video_url'=>'https://youtu.be/DLikpfc64cA',
            'cards'=>[['front'=>'Pregunta','back'=>'Respuesta']],
            'exercises'=>[['prompt'=>'Dos más dos','answer'=>'4','solution'=>'2+2=4']],
        ])->assertRedirect();
        $lesson=StudyLesson::where('title','Mi material privado')->firstOrFail();
        $this->assertSame('DLikpfc64cA',$lesson->video_id);
        $this->get(route('study.show',$lesson))->assertOk();
        $this->actingAs($other)->get(route('study.show',$lesson))->assertNotFound();
        $this->get(route('study.edit',$lesson))->assertNotFound();
        $this->get(route('study'))->assertOk()->assertDontSee('Mi material privado');
        $this->actingAs($owner)->delete(route('study.destroy',$lesson))->assertRedirect();
        $this->assertDatabaseMissing('study_lessons',['id'=>$lesson->id]);
    }
}
