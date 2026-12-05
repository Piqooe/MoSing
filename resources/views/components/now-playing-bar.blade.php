@props(['nowPlaying'])

<div data-player hidden
    data-initial-song="{{ $nowPlaying?->id }}"
    data-queue-url="{{ route('api.player.queue') }}"
    data-play-url="{{ url('/api/songs') }}"></div>
@include('partials.player', ['nowPlaying' => $nowPlaying])
@include('partials.mini-player', ['nowPlaying' => $nowPlaying])
