@extends('layouts.app')
@section('title','PlayLab | Únete a una partida')
@section('body-class','play-entry')
@section('content')
<section class="play-join-screen" aria-labelledby="join-title">
    <div class="play-entry-brand" aria-label="PlayLab"><span aria-hidden="true">✦</span> play<span>lab</span></div>
    <h1 id="join-title">¡Es hora de jugar!</h1>
    <p class="play-entry-subtitle">Ingresa el código que te compartió tu anfitrión.</p>
    <form class="play-entry-card" method="GET" action="{{ route('rooms.lookup') }}">
        <label for="game-pin">Código de partida</label>
        <input id="game-pin" name="code" value="{{ old('code', request('code')) }}" maxlength="6" minlength="6" pattern="[A-Za-z0-9]{6}" placeholder="ABC123" autocomplete="off" autocapitalize="characters" spellcheck="false" required aria-describedby="pin-help">
        <button class="play-enter-button" type="submit">Entrar a jugar <span aria-hidden="true">→</span></button>
        <small id="pin-help">6 letras o números. No necesitas una cuenta para jugar.</small>
    </form>
    <div class="play-entry-links">
        <a href="{{ route('rooms.index') }}">Explorar salas públicas</a>
        @auth
        <a href="{{ route('dashboard') }}">Mi panel de anfitrión</a>
        @else
        <a href="{{ route('login') }}">Soy anfitrión</a>
        @endauth
    </div>
</section>
@endsection
