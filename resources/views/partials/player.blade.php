@php
    use App\Support\Format;
    $duration = (int) ($nowPlaying?->duration ?? 0);
    $volume = 70;
    $iconBtn = 'flex items-center justify-center text-text-secondary transition-colors hover:text-white';
    $liked = (bool) ($nowPlaying?->is_liked ?? false);
@endphp

<footer data-player-shell @unless ($nowPlaying) hidden @endunless
    class="hidden h-[88px] shrink-0 items-center justify-between gap-4 border-t border-border bg-sidebar px-4 md:flex" aria-label="Now playing">
    <div class="flex w-[200px] min-w-0 items-center gap-3.5 lg:w-[300px]">
        <div data-player-cover class="size-14 shrink-0 overflow-hidden rounded">
            @if ($nowPlaying)
                <x-cover :src="$nowPlaying->cover_url" :art="$nowPlaying->artwork" :seed="$nowPlaying->album?->title ?? $nowPlaying->title" class="size-full" />
            @endif
        </div>
        <div class="flex min-w-0 flex-col gap-1">
            <a href="{{ $nowPlaying?->album ? route('albums.show', $nowPlaying->album) : '#' }}" data-player-title class="truncate text-sm font-semibold hover:underline">{{ $nowPlaying?->title }}</a>
            <a href="{{ $nowPlaying?->artist ? route('artists.show', $nowPlaying->artist) : '#' }}" data-player-artist class="truncate text-xs text-text-secondary hover:text-white hover:underline">{{ $nowPlaying?->artist?->name }}</a>
        </div>
        <button type="button" data-song-like data-like-persistent data-player-like
            data-song-id="{{ $nowPlaying?->id }}" data-song-title="{{ $nowPlaying?->title }}"
            data-song-like-url="{{ $nowPlaying ? route('api.songs.like', $nowPlaying) : '' }}"
            data-song-liked="{{ $liked ? 'true' : 'false' }}"
            aria-label="{{ $liked ? 'Remove' : 'Save' }} {{ $nowPlaying?->title }} {{ $liked ? 'from' : 'to' }} Liked Songs"
            aria-pressed="{{ $liked ? 'true' : 'false' }}"
            @class(['ml-1 shrink-0 transition hover:scale-105', $liked ? 'text-accent' : 'text-text-secondary'])>
            <x-lucide-heart @class(['size-[18px]', 'fill-current' => $liked]) />
        </button>
    </div>

    <div class="flex max-w-[552px] min-w-0 flex-1 flex-col items-center gap-2">
        <div class="flex items-center gap-6">
            <button type="button" data-player-shuffle aria-label="Shuffle" aria-pressed="false" class="{{ $iconBtn }} aria-pressed:text-accent">
                <x-lucide-shuffle class="size-[18px]" />
            </button>
            <button type="button" data-player-prev aria-label="Previous" class="text-white transition hover:scale-105">
                <x-lucide-skip-back class="size-[18px] fill-current" />
            </button>
            <button type="button" data-player-toggle aria-label="Play"
                class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-accent text-black transition hover:scale-105 hover:brightness-110 active:scale-95">
                <x-lucide-play data-icon-play class="size-[15px] translate-x-px fill-current" />
                <x-lucide-pause data-icon-pause class="hidden size-[15px] fill-current" />
            </button>
            <button type="button" data-player-next aria-label="Next" class="text-white transition hover:scale-105">
                <x-lucide-skip-forward class="size-[18px] fill-current" />
            </button>
            <button type="button" data-player-repeat aria-label="Repeat" aria-pressed="false" class="{{ $iconBtn }} aria-pressed:text-accent">
                <x-lucide-repeat data-icon-repeat class="size-[18px]" />
                <x-lucide-repeat-1 data-icon-repeat-one class="hidden size-[18px]" />
            </button>
        </div>

        <div class="flex w-full items-center gap-2.5">
            <span data-player-current class="w-9 shrink-0 text-xs text-text-secondary tabular-nums">0:00</span>
            <div class="group relative h-1 flex-1 rounded-full bg-track">
                <div data-player-progress class="pointer-events-none absolute inset-y-0 left-0 rounded-full bg-accent group-hover:bg-accent" style="width: 0%"></div>
                <div data-player-thumb class="pointer-events-none absolute top-1/2 size-3 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white opacity-0 shadow-[0_1px_4px_rgb(0_0_0/0.4)] transition-opacity group-hover:opacity-100" style="left: 0%"></div>
                <input type="range" data-player-seek min="0" max="{{ max(1, $duration) }}" step="1" value="0" aria-label="Seek"
                    class="absolute inset-x-0 top-1/2 h-4 w-full -translate-y-1/2 cursor-pointer opacity-0">
            </div>
            <span data-player-duration class="w-9 shrink-0 text-right text-xs text-text-secondary tabular-nums">{{ Format::duration($duration) }}</span>
        </div>
    </div>

    <div class="flex w-[200px] items-center justify-end gap-4 lg:w-[300px]">
        <button type="button" aria-label="Lyrics" class="{{ $iconBtn }} hidden lg:flex"><x-lucide-mic-vocal class="size-[18px]" /></button>
        <button type="button" aria-label="Queue" class="{{ $iconBtn }}"><x-lucide-list-music class="size-[18px]" /></button>
        <button type="button" aria-label="Connect to a device" class="{{ $iconBtn }} hidden lg:flex"><x-lucide-monitor-speaker class="size-[18px]" /></button>
        <div class="flex items-center gap-2">
            <button type="button" data-player-mute aria-label="Mute" aria-pressed="false" class="{{ $iconBtn }}">
                <x-lucide-volume-2 data-icon-volume class="size-[18px]" />
                <x-lucide-volume-x data-icon-muted class="hidden size-[18px]" />
            </button>
            <div class="group relative hidden h-1 w-24 rounded-full bg-track lg:block">
                <div data-player-volume-fill class="pointer-events-none absolute inset-y-0 left-0 rounded-full bg-white group-hover:bg-accent" style="width: {{ $volume }}%"></div>
                <input type="range" data-player-volume min="0" max="100" step="1" value="{{ $volume }}" aria-label="Volume"
                    class="absolute inset-x-0 top-1/2 h-4 w-full -translate-y-1/2 cursor-pointer opacity-0">
            </div>
        </div>
        <button type="button" aria-label="Full screen" class="{{ $iconBtn }} hidden lg:flex"><x-lucide-maximize-2 class="size-4" /></button>
    </div>
</footer>
