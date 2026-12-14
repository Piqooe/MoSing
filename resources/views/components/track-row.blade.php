@props(['song', 'index' => 1, 'playing' => false, 'meta' => null, 'removeAction' => null, 'showAlbum' => true])

@php
    $grid = $showAlbum
        ? 'grid-cols-[minmax(0,1fr)_32px_18px] md:grid-cols-[32px_minmax(0,1fr)_minmax(0,180px)_32px_56px_18px] xl:grid-cols-[32px_minmax(0,1fr)_240px_140px_32px_56px_18px]'
        : 'grid-cols-[minmax(0,1fr)_32px_18px] md:grid-cols-[32px_minmax(0,1fr)_140px_32px_56px_18px]';
    $liked = (bool) ($song->is_liked ?? false);
@endphp

<div data-song-row="{{ $song->id }}" {{ $attributes->class([
    'group grid h-14 items-center gap-3 rounded-md px-2 transition-colors duration-150 md:gap-4 md:px-4',
    $grid,
    'hover:bg-card-hover data-active:bg-accent/8 data-active:hover:bg-accent/12',
]) }} @if ($playing) data-active @endif>
    <div class="relative hidden h-10 items-center justify-center md:flex">
        <span class="mosing-eq hidden group-hover:hidden!">
            <x-equalizer />
        </span>
        <span data-track-number class="mosing-num text-[15px] text-text-secondary tabular-nums group-hover:hidden">{{ $index }}</span>
        <button type="button" data-play-song="{{ $song->id }}" aria-label="Play {{ $song->title }}" class="hidden text-white group-hover:block">
            <x-lucide-play class="size-3.5 fill-current" />
        </button>
    </div>

    @once
        <style>
            [data-song-row][data-active] .mosing-eq {
                display: flex !important;
            }
            [data-song-row]:hover .mosing-eq {
                display: none !important;
            }
            [data-song-row][data-active] .mosing-num {
                display: none !important;
            }
        </style>
    @endonce

    <div class="flex min-w-0 items-center gap-3">
        <x-cover :src="$song->cover_url" :art="$song->artwork" :seed="$song->album->title ?? $song->title" class="size-10 rounded" />
        <div class="flex min-w-0 flex-col gap-1">
            <a href="#" class="truncate text-[15px] leading-[18px] text-white group-data-active:text-accent hover:underline">{{ $song->title }}</a>
            <a href="#" class="truncate text-[13px] leading-4 text-text-secondary group-hover:text-white hover:underline">{{ $song->artist->name }}</a>
        </div>
    </div>

    @if ($showAlbum)
        <a href="#" class="hidden truncate text-sm text-text-secondary group-hover:text-white hover:underline md:block">{{ $song->album?->title ?? $song->title }}</a>
    @endif

    <span @class(['hidden truncate text-sm text-text-secondary tabular-nums', $showAlbum ? 'xl:block' : 'md:block'])>{{ $meta ?? \App\Support\Format::plays($song->plays) }}</span>

    <button type="button" data-song-like data-song-id="{{ $song->id }}" data-song-title="{{ $song->title }}"
        data-song-like-url="{{ route('api.songs.like', $song) }}"
        data-song-liked="{{ $liked ? 'true' : 'false' }}"
        aria-label="{{ $liked ? 'Remove' : 'Save' }} {{ $song->title }} {{ $liked ? 'from' : 'to' }} Liked Songs"
        aria-pressed="{{ $liked ? 'true' : 'false' }}"
        @class([
            'flex size-8 items-center justify-center transition hover:scale-105',
            $liked ? 'text-accent' : 'text-text-secondary opacity-0 group-hover:opacity-100 focus-visible:opacity-100 hover:text-white',
        ])>
        <x-lucide-heart @class(['size-[18px]', 'fill-current' => $liked]) />
    </button>

    <span class="hidden text-sm text-text-secondary tabular-nums md:block">{{ \App\Support\Format::duration($song->duration) }}</span>

    @if ($removeAction)
        <form method="POST" action="{{ $removeAction }}" class="flex">
            @csrf
            @method('DELETE')
            <button type="submit" aria-label="Hapus {{ $song->title }} dari playlist"
                class="flex size-[18px] items-center justify-center text-text-secondary transition-colors hover:text-danger">
                <x-lucide-trash-2 class="size-[18px]" />
            </button>
        </form>
    @else
        <button type="button" aria-label="More options for {{ $song->title }}"
            class="flex size-[18px] items-center justify-center text-text-secondary transition-opacity hover:text-white md:text-white md:opacity-0 md:group-hover:opacity-100 md:focus-visible:opacity-100">
            <x-lucide-ellipsis class="size-[18px]" />
        </button>
    @endif
</div>