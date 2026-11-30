@extends('layouts.app')
@section('title','Unirse a '.$room->title.' | PlayLab')
@section('body-class','play-entry')
@section('content')
<section class="play-join-screen" aria-labelledby="join-title">
    <div class="play-entry-brand" aria-label="PlayLab"><span aria-hidden="true">✦</span> play<span>lab</span></div>
    <h1 id="join-title">Elige tu apodo</h1>
    <p class="play-entry-subtitle">{{ $room->title }} · {{ $room->quiz->title }}</p>
    <form class="play-entry-card play-nickname-card" method="POST" action="{{ route('rooms.join') }}">
        @csrf
        <div class="play-pin-label">CÓDIGO <strong>{{ $room->code }}</strong></div>
        <input type="hidden" name="code" value="{{ $room->code }}">
        <label for="display-name">Tu apodo</label>
        <input id="display-name" name="display_name" maxlength="40" value="{{ old('display_name',auth()->user()->name ?? '') }}" required placeholder="Escribe tu nombre" autocomplete="nickname">
        <label for="avatar">Elige tu avatar</label>
        <select id="avatar" name="avatar">
            @foreach(['🎮','🚀','🦊','🐼','🐸','🐯','🦄','🐙','🤖','🐱','👾'] as $avatar)
            <option value="{{ $avatar }}" @selected(old('avatar','🎮')===$avatar)>{{ $avatar }}</option>
            @endforeach
        </select>
        @if($room->visibility==='private' && $room->password_hash)
        <label for="room-password">Contraseña de sala</label>
        <input id="room-password" type="password" name="password" required autocomplete="off">
        @endif
        <button class="play-enter-button" type="submit">¡Vamos! <span aria-hidden="true">→</span></button>
    </form>
    <div class="play-entry-links"><a href="{{ route('home') }}">← Cambiar código de partida</a></div>
</section>
@endsection
