@extends('layouts.admin')

@section('title', 'Songs')
@section('breadcrumb', 'Catalog / Songs')
@section('heading', 'Songs')

@php
    use App\Http\Controllers\Admin\SongController;
    $fmt = fn (int $s) => intdiv($s, 60).':'.str_pad($s % 60, 2, '0', STR_PAD_LEFT);
@endphp

@section('content')
    <form method="GET" class="mb-6 flex flex-wrap items-center gap-2.5">
        <x-admin.search-input placeholder="Search by title or artist" />
        <x-admin.filter-select name="genre" placeholder="All genres" :value="request('genre')" :options="$genres->pluck('name', 'slug')" />
        <x-admin.filter-select name="status" placeholder="All status" :value="request('status')" :options="SongController::STATUSES" />
        <x-admin.filter-select name="sort" :value="$sort" :options="SongController::SORTS" prefix="Sort: " />
        <div class="ml-auto flex items-center gap-4">
            <span class="text-sm text-text-secondary">{{ number_format($songs->total()) }} songs</span>
            <x-admin.add-button modal="song-modal">Add Song</x-admin.add-button>
        </div>
    </form>

    <form id="bulk-form" method="POST" action="{{ route('admin.songs.bulk') }}" data-bulk-bar hidden
        class="mb-6 flex items-center gap-3 rounded-[10px] border border-accent/25 bg-accent/8 px-4 py-2.5">
        @csrf
        <input type="checkbox" checked data-bulk-clear aria-label="Clear selection" class="size-[18px] cursor-pointer accent-accent">
        <span class="mr-1 text-sm font-semibold"><span data-bulk-count>0</span> selected</span>
        <input type="hidden" name="action" value="status">
        <details class="relative">
            <summary class="flex h-9 cursor-pointer list-none items-center rounded-lg bg-card px-3.5 text-[13px] font-semibold transition hover:bg-card-hover">Change status</summary>
            <div class="absolute top-full left-0 z-20 mt-1 w-44 rounded-lg border border-border bg-card p-1 shadow-xl">
                @foreach (SongController::STATUSES as $value => $label)
                    <button type="submit" name="status" value="{{ $value }}" class="block w-full rounded-md px-3 py-2 text-left text-sm hover:bg-card-hover">{{ $label }}</button>
                @endforeach
            </div>
        </details>
        <button type="button" data-bulk-delete
            data-confirm-action="{{ route('admin.songs.bulk') }}" data-confirm-method="POST"
            class="flex h-9 items-center gap-2 rounded-lg bg-danger px-3.5 text-[13px] font-semibold transition hover:brightness-110">
            <x-lucide-trash-2 class="size-4" /> Delete
        </button>
    </form>

    <div class="overflow-x-auto rounded-[10px] border border-border bg-content">
        <table class="w-full min-w-[980px] text-left">
            <thead class="border-b border-border text-xs tracking-[0.06em] text-text-secondary uppercase">
                <tr>
                    <th class="w-14 py-4 pl-5"><input type="checkbox" data-select-all aria-label="Select all songs" class="size-[18px] cursor-pointer accent-accent"></th>
                    <th class="px-3 py-4 font-semibold">Title</th>
                    <th class="px-3 py-4 font-semibold">Album</th>
                    <th class="px-3 py-4 font-semibold">Genre</th>
                    <th class="px-3 py-4 font-semibold">Duration</th>
                    <th class="px-3 py-4 font-semibold">Plays</th>
                    <th class="px-3 py-4 font-semibold">Status</th>
                    <th class="py-4 pr-5 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($songs as $song)
                    @php
                        $record = [
                            'title' => $song->title,
                            'artist_id' => $song->artist_id,
                            'album_id' => $song->album_id,
                            'category_id' => $song->category_id,
                            'track_number' => $song->track_number,
                            'release_date' => $song->release_date?->toDateString(),
                            'duration' => $fmt($song->duration),
                            'publish' => $song->status === 'published',
                            'cover' => $song->cover_url,
                            'audio' => $song->audio_url ? basename($song->audio_url) : null,
                        ];
                    @endphp
                    <tr class="transition hover:bg-white/[0.02] has-checked:bg-accent/[0.04]">
                        <td class="py-3 pl-5">
                            <input type="checkbox" name="ids[]" value="{{ $song->id }}" form="bulk-form" data-row-check data-title="{{ $song->title }}" aria-label="Select {{ $song->title }}" class="size-[18px] cursor-pointer accent-accent">
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-3">
                                <x-cover :src="$song->cover_url" :art="$song->artwork" :seed="$song->title" class="size-10 rounded" />
                                <div class="min-w-0">
                                    <p class="truncate text-[15px] font-semibold">{{ $song->title }}</p>
                                    <p class="truncate text-xs text-text-secondary">{{ $song->artist?->name }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-sm text-text-secondary">{{ $song->album?->title ?? '—' }}</td>
                        <td class="px-3 py-3">
                            @if ($song->category)
                                <x-admin.pill :color="$song->category->accent()">{{ $song->category->name }}</x-admin.pill>
                            @else
                                <span class="text-sm text-muted">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-sm text-text-secondary tabular-nums">{{ $fmt($song->duration) }}</td>
                        <td class="px-3 py-3 text-sm text-text-secondary tabular-nums">{{ number_format($song->plays) }}</td>
                        <td class="px-3 py-3"><x-admin.status :value="$song->status" /></td>
                        <td class="py-3 pr-5">
                            <div class="flex justify-end gap-2">
                                <x-admin.icon-button icon="pencil" label="Edit {{ $song->title }}" data-open-modal="song-modal" data-mode="edit"
                                    data-action="{{ route('admin.songs.update', $song) }}" data-id="{{ $song->id }}" data-record="{{ json_encode($record) }}" />
                                <x-admin.icon-button icon="trash-2" label="Delete {{ $song->title }}" danger
                                    data-confirm-action="{{ route('admin.songs.destroy', $song) }}"
                                    data-confirm-title="Delete “{{ $song->title }}”?"
                                    data-confirm-body="“{{ $song->title }}” will be permanently removed from the catalog, playlists and listeners' libraries. This action cannot be undone."
                                    data-confirm-label="Delete song" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-16 text-center text-sm text-text-secondary">Tidak ada lagu yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.table-footer :paginator="$songs" noun="songs" />
@endsection

@push('modals')
    <x-admin.modal id="song-modal" title="Add new song" edit-title="Edit song" subtitle="Upload audio and fill in the song details."
        :action="route('admin.songs.store')" submit="Save song" files>
        <div class="grid gap-6 sm:grid-cols-[minmax(0,1fr)_160px]">
            <div class="flex flex-col gap-3">
                <label data-dropzone class="flex cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-outline px-4 py-6 text-center transition hover:border-accent data-[dragging]:border-accent data-[dragging]:bg-accent/5">
                    <input type="file" name="audio" accept=".mp3,.wav,.flac,audio/mpeg,audio/wav,audio/flac" data-audio-input data-max-size="{{ 50 * 1024 * 1024 }}" class="sr-only">
                    <span class="flex size-11 items-center justify-center rounded-full bg-accent/12 text-accent"><x-lucide-file-audio class="size-5" /></span>
                    <span class="mt-3 text-[15px] font-semibold">Drop audio file or browse</span>
                    <span class="mt-1 text-xs text-text-secondary">MP3, WAV or FLAC · max 50 MB</span>
                </label>
                <div data-audio-card hidden class="flex items-center gap-3 rounded-lg bg-card px-3 py-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-md bg-accent/12 text-accent"><x-lucide-music class="size-[18px]" /></span>
                    <div class="min-w-0 flex-1">
                        <p data-audio-name class="truncate text-sm font-semibold"></p>
                        <div class="mt-1.5 h-1 rounded-full bg-white/10"><div class="h-full w-full rounded-full bg-accent"></div></div>
                        <p data-audio-meta class="mt-1.5 text-[11px] text-text-secondary"></p>
                    </div>
                    <button type="button" data-audio-clear class="p-1 text-text-secondary hover:text-white" aria-label="Remove audio file"><x-lucide-x class="size-4" /></button>
                </div>
            </div>

            <div class="flex flex-col items-center text-center">
                <label class="group relative block size-[132px] cursor-pointer overflow-hidden rounded-lg bg-card">
                    <input type="file" name="cover" accept="image/png,image/jpeg" data-cover-input data-max-size="{{ 5 * 1024 * 1024 }}" class="sr-only">
                    <img data-cover-preview alt="" hidden class="absolute inset-0 size-full object-cover">
                    <span data-cover-empty class="absolute inset-0 flex items-center justify-center text-muted"><x-lucide-image class="size-8" /></span>
                    <span class="absolute bottom-2 left-1/2 flex -translate-x-1/2 items-center gap-1.5 rounded-md bg-black/80 px-2.5 py-1.5 text-xs font-semibold whitespace-nowrap">
                        <x-lucide-image class="size-3.5" /> Change
                    </span>
                </label>
                <p class="mt-3 text-sm font-semibold">Cover image</p>
                <p class="mt-0.5 text-xs text-text-secondary">JPG/PNG, min 640×640</p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_140px]">
            <x-admin.field label="Song title" name="title" placeholder="Starlight Avenue" />
            <x-admin.field label="Track number" name="track_number" type="number" placeholder="1" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="Artist" name="artist_id" :options="$artists->pluck('name', 'id')" placeholder="Choose artist" data-artist-select />
            <label class="flex min-w-0 flex-col gap-2">
                <span class="text-sm font-semibold">Album</span>
                <span class="relative">
                    <select name="album_id" data-field="album_id" data-album-select class="h-11 w-full cursor-pointer appearance-none rounded-lg border border-border bg-card px-3.5 pr-10 text-[15px] focus:border-accent focus:outline-none">
                        <option value="">No album (single)</option>
                        @foreach ($albums as $album)
                            <option value="{{ $album->id }}" data-artist="{{ $album->artist_id }}" @selected(old('album_id') == $album->id)>{{ $album->title }}</option>
                        @endforeach
                    </select>
                    <x-lucide-chevron-down class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-text-secondary" />
                </span>
            </label>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-admin.field label="Genre" name="category_id" :options="$genres->pluck('name', 'id')" placeholder="Choose genre" />
            <x-admin.field label="Release date" name="release_date" type="date" />
            <x-admin.field label="Duration" name="duration" placeholder="3:42 (auto)" />
        </div>
        <x-admin.toggle name="publish" label="Publish immediately" hint="The song will be visible to all listeners after saving." />
    </x-admin.modal>
@endpush
