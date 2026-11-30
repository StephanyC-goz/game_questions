<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\GameRoom;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\StudyController;
use App\Http\Controllers\PresentController;
use App\Http\Controllers\MakeController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\StudentController;

Route::get('/', fn()=>view('home'))->name('home');
Route::get('/explorar/discover', [DiscoverController::class,'index'])->name('discover');
Route::get('/descubrir/{quiz}', [DiscoverController::class,'show'])->name('discover.show');
Route::post('/descubrir/{quiz}/favorito', [DiscoverController::class,'favorite'])->middleware('auth')->name('discover.favorite');
Route::get('/explorar/learn',[StudyController::class,'index'])->name('study');
Route::middleware('auth')->group(function(){
    Route::get('/estudio/crear',[StudyController::class,'create'])->name('study.create');
    Route::post('/estudio',[StudyController::class,'store'])->name('study.store');
    Route::get('/estudio/{lesson}/editar',[StudyController::class,'edit'])->name('study.edit');
    Route::put('/estudio/{lesson}',[StudyController::class,'update'])->name('study.update');
    Route::delete('/estudio/{lesson}',[StudyController::class,'destroy'])->name('study.destroy');
});
Route::get('/estudio/{lesson}',[StudyController::class,'show'])->whereNumber('lesson')->name('study.show');
Route::get('/explorar/present',[PresentController::class,'index'])->name('present');
Route::middleware('auth')->group(function(){
    Route::get('/presentaciones/crear',[PresentController::class,'create'])->name('present.create');
    Route::post('/presentaciones',[PresentController::class,'store'])->name('present.store');
    Route::get('/presentaciones/{presentation}/editar',[PresentController::class,'edit'])->name('present.edit');
    Route::get('/presentaciones/{presentation}/pdf',[PresentController::class,'pdf'])->name('present.pdf');
    Route::get('/presentaciones/{presentation}',[PresentController::class,'show'])->whereNumber('presentation')->name('present.show');
    Route::put('/presentaciones/{presentation}',[PresentController::class,'update'])->name('present.update');
    Route::delete('/presentaciones/{presentation}',[PresentController::class,'destroy'])->name('present.destroy');
    Route::get('/informes/{room}',[PresentController::class,'report'])->name('present.report');
    Route::get('/informes/{room}/csv',[PresentController::class,'csv'])->name('present.csv');
});
Route::get('/explorar/make',[MakeController::class,'index'])->name('make');
Route::middleware('auth')->group(function(){
    Route::get('/crear/editor',[MakeController::class,'editor'])->name('make.editor');
    Route::get('/crear/editor/{quiz}',[MakeController::class,'edit'])->name('make.edit');
    Route::post('/crear/editor',[MakeController::class,'save'])->name('make.save');
    Route::put('/crear/editor/{quiz}',[MakeController::class,'save'])->name('make.update');
    Route::post('/crear/generar',[MakeController::class,'generate'])->middleware('throttle:3,1')->name('make.generate');
});
Route::middleware('auth')->group(function(){
 Route::get('/perfil',[CommunityController::class,'profile'])->name('profile');
 Route::post('/perfil',[CommunityController::class,'updateProfile'])->name('profile.update');
 Route::post('/descubrir/{quiz}/valoracion',[CommunityController::class,'review'])->middleware('throttle:15,1')->name('community.review');
 Route::post('/descubrir/{quiz}/reporte',[CommunityController::class,'report'])->middleware('throttle:5,1')->name('community.report');
 Route::get('/administracion',[CommunityController::class,'admin'])->name('community.admin');
 Route::post('/administracion/reportes/{report}',[CommunityController::class,'moderate'])->name('community.moderate');
 Route::post('/estudio/{lesson}/progreso',[CommunityController::class,'progress'])->middleware('throttle:60,1')->name('study.progress');
});
Route::get('/herramientas',[StudentController::class,'tools'])->name('student.tools');
Route::middleware('auth')->group(function(){
 Route::get('/recompensas',[StudentController::class,'rewards'])->name('student.rewards');
 Route::post('/recompensas/mision/{mission}',[StudentController::class,'claim'])->name('student.claim');
 Route::post('/recompensas/comprar/{item}',[StudentController::class,'buy'])->name('student.buy');
 Route::post('/recompensas/equipar/{item}',[StudentController::class,'equip'])->name('student.equip');
 Route::get('/aulas',[StudentController::class,'classes'])->name('student.classes');
 Route::post('/aulas',[StudentController::class,'createClass'])->name('student.createClass');
 Route::post('/aulas/unirse',[StudentController::class,'joinClass'])->middleware('throttle:10,1')->name('student.joinClass');
 Route::get('/aulas/{id}',[StudentController::class,'showClass'])->whereNumber('id')->name('student.class');
 Route::post('/aulas/{id}/actividad',[StudentController::class,'assign'])->whereNumber('id')->name('student.assign');
 Route::post('/herramientas/apuntes',[StudentController::class,'notes'])->name('student.notes');
 Route::post('/herramientas/tutor',[StudentController::class,'tutor'])->middleware('throttle:3,1')->name('student.tutor');
});
Route::get('/explorar/{section}', [WorkspaceController::class,'index'])->whereIn('section',['discover','learn','present','make'])->name('workspace');
Route::get('/practicar/{quiz}', [WorkspaceController::class,'practice'])->name('workspace.practice');
Route::get('/salas-publicas',[RoomController::class,'index'])->name('rooms.index');
Route::get('/salas', function (Request $request) {
    $data = $request->validate(['code' => ['required', 'string', 'regex:/^[A-Za-z0-9]{6}$/']]);
    $code = strtoupper($data['code']);
    if (!GameRoom::where('code', $code)->exists()) {
        return redirect()->route('home')->withInput()->withErrors(['code' => 'No encontramos una partida con ese código. Revisa e inténtalo de nuevo.']);
    }
    return redirect()->route('rooms.show', $code);
})->name('rooms.lookup');
Route::post('/salas/unirse',[RoomController::class,'join'])->middleware('throttle:20,1')->name('rooms.join');
Route::get('/salas/{code}',[RoomController::class,'show'])->where('code','[A-Za-z0-9]{6}')->name('rooms.show');
Route::get('/salas/{code}/estado',[RoomController::class,'state'])->middleware('throttle:120,1')->name('rooms.state');
Route::post('/salas/{code}/reaccion',[RoomController::class,'react'])->middleware('throttle:20,1')->name('rooms.react');
Route::post('/salas/{code}/retirar/{player}',[RoomController::class,'kick'])->middleware('auth')->name('rooms.kick');
Route::post('/salas/{code}/responder',[RoomController::class,'answer'])->middleware('throttle:30,1')->name('rooms.answer');

Route::middleware('guest')->group(function(){
    Route::get('/ingresar',[AuthController::class,'loginForm'])->name('login');
    Route::post('/ingresar',[AuthController::class,'login'])->middleware('throttle:8,1');
    Route::get('/registro',[AuthController::class,'registerForm'])->name('register');
    Route::post('/registro',[AuthController::class,'register'])->middleware('throttle:5,1');
    Route::get('/recuperar-contrasena',[AuthController::class,'forgotForm'])->name('password.request');
    Route::post('/recuperar-contrasena',[AuthController::class,'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}',[AuthController::class,'resetForm'])->name('password.reset');
    Route::post('/restablecer-contrasena',[AuthController::class,'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function(){
    Route::post('/salir',[AuthController::class,'logout'])->name('logout');
    Route::get('/panel',DashboardController::class)->name('dashboard');
    Route::get('/cuestionarios',[QuizController::class,'index'])->name('quizzes.index');
    Route::get('/cuestionarios/crear',[QuizController::class,'create'])->name('quizzes.create');
    Route::post('/cuestionarios',[QuizController::class,'store'])->name('quizzes.store');
    Route::get('/cuestionarios/{quiz}/editar',[QuizController::class,'edit'])->name('quizzes.edit');
    Route::put('/cuestionarios/{quiz}',[QuizController::class,'update'])->name('quizzes.update');
    Route::delete('/cuestionarios/{quiz}',[QuizController::class,'destroy'])->name('quizzes.destroy');
    Route::get('/cuestionarios/{quiz}/preguntas/crear',[QuestionController::class,'create'])->name('questions.create');
    Route::post('/cuestionarios/{quiz}/preguntas',[QuestionController::class,'store'])->name('questions.store');
    Route::get('/preguntas/{question}/editar',[QuestionController::class,'edit'])->name('questions.edit');
    Route::put('/preguntas/{question}',[QuestionController::class,'update'])->name('questions.update');
    Route::delete('/preguntas/{question}',[QuestionController::class,'destroy'])->name('questions.destroy');
    Route::get('/salas/crear',[RoomController::class,'create'])->name('rooms.create');
    Route::post('/salas',[RoomController::class,'store'])->name('rooms.store');
    Route::post('/salas/{code}/iniciar',[RoomController::class,'start'])->name('rooms.start');
    Route::post('/salas/{code}/revelar',[RoomController::class,'reveal'])->name('rooms.reveal');
    Route::post('/salas/{code}/siguiente',[RoomController::class,'next'])->name('rooms.next');
    Route::post('/salas/{code}/finalizar',[RoomController::class,'finish'])->name('rooms.finish');
});
