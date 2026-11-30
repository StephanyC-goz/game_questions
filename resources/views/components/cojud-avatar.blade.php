@props(['avatar'=>'🎮','label'=>'Avatar'])
@php $avatars=['🎮'=>'gamer','🚀'=>'rocket','🦊'=>'fox','🐼'=>'panda','🐸'=>'frog','🐯'=>'tiger','🦄'=>'unicorn','🐙'=>'octopus','🤖'=>'robot','🐱'=>'cat','👾'=>'alien','🦉'=>'owl']; $file=$avatars[$avatar] ?? 'gamer'; @endphp
<img {{ $attributes->class(['cojud-avatar']) }} src="{{ asset('avatars/'.$file.'.svg') }}" alt="{{ $label }}" width="64" height="64">