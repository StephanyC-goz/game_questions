@extends('layouts.app')
@section('title','Unirse a '.$room->title.' | Cojud')
@section('body-class','play-entry')
@section('content')
<section class="play-join-screen" aria-labelledby="join-title">
    <div class="play-entry-brand" aria-label="Cojud"><span aria-hidden="true">✦</span> Co<span>jud</span></div>
    <h1 id="join-title">Elige tu apodo</h1>
    <p class="play-entry-subtitle">{{ $room->title }} · {{ $room->quiz->title }}</p>
    <form class="play-entry-card play-nickname-card" method="POST" action="{{ route('rooms.join') }}">
        @csrf
        <div class="play-pin-label">CÓDIGO <strong>{{ $room->code }}</strong></div>
        <input type="hidden" name="code" value="{{ $room->code }}">
        <label for="display-name">Tu apodo</label>
        <input id="display-name" name="display_name" maxlength="40" value="{{ old('display_name',auth()->user()->name ?? '') }}" required placeholder="Escribe tu nombre" autocomplete="nickname">
        <fieldset class="avatar-picker"><legend>Elige tu avatar</legend>@foreach(\App\Http\Controllers\CommunityController::AVATARS as $avatar)<label class="avatar-choice"><input type="radio" name="avatar" value="{{ $avatar }}" @checked(old('avatar','🎮')===$avatar)><x-cojud-avatar :avatar="$avatar" :label="'Avatar '.$avatar"/></label>@endforeach</fieldset>
        @if($room->visibility==='private' && $room->password_hash)
        <label for="room-password">Contraseña de sala</label>
        <input id="room-password" type="password" name="password" required autocomplete="off">
        @endif
        <button class="play-enter-button" type="submit">¡Vamos! <span aria-hidden="true">→</span></button>
    </form>
    <div class="play-entry-links"><a href="{{ route('home') }}">← Cambiar código de partida</a></div>
</section>
@endsection
