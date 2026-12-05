@php($liked = (bool) ($nowPlaying?->is_liked ?? false))

<div data-player-shell @unless ($nowPlaying) hidden @endunless class="shrink-0 bg-bg px-2 pb-1.5 md:hidden">
    <div class="relative flex h-[58px] items-center gap-3 rounded-lg bg-mini-player py-2 pr-3 pl-2 shadow-[0_4px_16px_rgb(0_0_0/0.6)]">
        <div data-player-cover class="size-10 shrink-0 overflow-hidden rounded">
            @if ($nowPlaying)
                <x-cover :src="$nowPlaying->cover_url" :art="$nowPlaying->artwork" :seed="$nowPlaying->album?->title ?? $nowPlaying->title" class="size-full" />
            @endif
        </div>
        <a href="{{ $nowPlaying?->album ? route('albums.show', $nowPlaying->album) : '#' }}" data-player-title-link class="flex min-w-0 flex-1 flex-col gap-0.5">
            <span data-player-title class="truncate text-[13px] font-semibold">{{ $nowPlaying?->title }}</span>
            <span data-player-artist class="truncate text-xs text-text-secondary">{{ $nowPlaying?->artist?->name }}</span>
        </a>
        <button type="button" aria-label="Connect to a device" class="p-1.5 text-text-secondary"><x-lucide-monitor-speaker class="size-5" /></button>
        <button type="button" data-song-like data-like-persistent data-player-like
            data-song-id="{{ $nowPlaying?->id }}" data-song-title="{{ $nowPlaying?->title }}"
            data-song-like-url="{{ $nowPlaying ? route('api.songs.like', $nowPlaying) : '' }}"
            data-song-liked="{{ $liked ? 'true' : 'false' }}"
            aria-label="{{ $liked ? 'Remove' : 'Save' }} {{ $nowPlaying?->title }} {{ $liked ? 'from' : 'to' }} Liked Songs"
            aria-pressed="{{ $liked ? 'true' : 'false' }}"
            @class(['p-1.5', $liked ? 'text-accent' : 'text-text-secondary'])>
            <x-lucide-heart @class(['size-5', 'fill-current' => $liked]) />
        </button>
        <button type="button" data-player-toggle aria-label="Play" class="p-1 text-white">
            <x-lucide-play data-icon-play class="size-[22px] fill-current" />
            <x-lucide-pause data-icon-pause class="hidden size-[22px] fill-current" />
        </button>

        <div class="absolute inset-x-2 bottom-0.5 h-0.5 rounded-full bg-white/20" aria-hidden="true">
            <div data-player-progress class="h-full rounded-full bg-accent" style="width: 0%"></div>
        </div>
    </div>
</div>
