@extends('layouts.app')
@section('title',$room->title.' | Cojud')
@section('body-class','play-live')
@section('content')
<div id="game-app" class="game-shell" data-room-code="{{ $room->code }}" data-is-host="{{ $isHost?'1':'0' }}" data-state-url="{{ route('rooms.state',$room->code) }}" data-answer-url="{{ route('rooms.answer',$room->code) }}" data-start-url="{{ route('rooms.start',$room->code) }}" data-reveal-url="{{ route('rooms.reveal',$room->code) }}" data-next-url="{{ route('rooms.next',$room->code) }}" data-finish-url="{{ route('rooms.finish',$room->code) }}">
<div class="game-topbar"><div><a class="back-link" href="{{ $isHost?route('dashboard'):route('home') }}">← Salir</a><h1>{{ $room->title }}</h1></div><div class="game-top-actions"><span class="room-code-chip">CÓDIGO <strong>{{ $room->code }}</strong></span>@if($isHost)<button class="btn btn-outline btn-sm" type="button" id="game-fullscreen">Pantalla completa</button><a class="btn btn-outline btn-sm" href="{{ route('present.report',$room) }}" target="_blank" rel="noopener">Informe</a>@endif<button id="sound-toggle" class="btn btn-outline btn-sm" type="button">🔊 Sonido</button></div></div>
<div id="game-stage"><div class="loading-game"><div class="loading-spinner"></div><strong>Conectando con la sala...</strong><small>Preparando la partida</small></div></div>
</div>
@if($isHost)<script>document.getElementById('game-fullscreen').addEventListener('click',async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await document.documentElement.requestFullscreen();}catch(_){alert('Pantalla completa no disponible.');}});</script>@endif
@endsection
