@extends('layouts.app')

@section('title', $playlist->title)

@php
    use App\Support\Format;

    $hasSongs = $songs->isNotEmpty();
    $ownedByMe = ($isOwner ?? false) || (($playlist->owner->name ?? null) === ($currentUser->name ?? null));
    $saved = (bool) ($playlist->is_saved ?? ! $ownedByMe);
    $iconBtn = 'flex items-center justify-center text-text-secondary transition hover:scale-105 hover:text-white';
    $likeBtn = 'flex items-center justify-center transition hover:scale-105 '.($saved ? 'text-accent' : 'text-text-secondary hover:text-white');
@endphp

@section('content')
    <x-playlist-header :playlist="$playlist" :total-duration="$totalDuration" />

    <div class="bg-linear-to-b from-white/4 to-transparent px-4 pt-2 pb-3 md:px-6 md:py-6">
        <div class="flex items-center justify-between md:hidden">
            <div class="flex items-center gap-[22px]">
                @unless ($ownedByMe)
                    <button type="button" aria-label="{{ $saved ? 'Remove from' : 'Save to' }} Your Library" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                        class="{{ $likeBtn }}">
                        <x-lucide-heart @class(['size-6', 'fill-current' => $saved]) />
                    </button>
                @endunless
                @if ($hasSongs)
                    <button type="button" aria-label="Download" class="{{ $iconBtn }}"><x-lucide-download class="size-[22px]" /></button>
                @endif
                @if ($ownedByMe)
                    <div class="relative" data-playlist-menu-wrapper>
                        <button type="button" data-playlist-menu-btn aria-label="More options for {{ $playlist->title }}" aria-expanded="false" class="{{ $iconBtn }}">
                            <x-lucide-ellipsis class="size-[22px]" />
                        </button>
                        <div data-playlist-menu class="hidden absolute left-0 top-full z-40 mt-2 w-48 rounded-md border border-border bg-card p-1 shadow-xl">
                            <button type="button" data-open-edit-playlist class="flex w-full items-center gap-2.5 rounded px-3 py-2 text-left text-sm text-white transition hover:bg-white/10">
                                <x-lucide-pencil class="size-4 text-text-secondary" />
                                Edit details
                            </button>
                            <button type="button" data-open-delete-playlist class="flex w-full items-center gap-2.5 rounded px-3 py-2 text-left text-sm text-red-400 transition hover:bg-white/10">
                                <x-lucide-trash-2 class="size-4" />
                                Delete playlist
                            </button>
                        </div>
                    </div>
                @endif
            </div>
            @if ($hasSongs)
                <div class="flex items-center gap-5">
                    <button type="button" aria-label="Shuffle" aria-pressed="true" class="flex text-accent transition hover:scale-105"><x-lucide-shuffle class="size-6" /></button>
                    <x-play-button size="xl" label="Play {{ $playlist->title }}" data-play-collection="playlist:{{ $playlist->id }}" class="size-[52px]!" />
                </div>
            @endif
        </div>
        <div class="hidden items-center justify-between md:flex">
            <div class="flex items-center gap-7">
                @if ($hasSongs)
                    <x-play-button size="xl" label="Play {{ $playlist->title }}" data-play-collection="playlist:{{ $playlist->id }}" class="shadow-play" />
                    <button type="button" aria-label="Shuffle" aria-pressed="true" class="flex text-accent transition hover:scale-105"><x-lucide-shuffle class="size-7" /></button>
                @endif
                @unless ($ownedByMe)
                    <button type="button" aria-label="{{ $saved ? 'Remove from' : 'Save to' }} Your Library" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                        class="{{ $likeBtn }}">
                        <x-lucide-heart @class(['size-[30px]', 'fill-current' => $saved]) />
                    </button>
                @endunless
                @if ($hasSongs)
                    <button type="button" aria-label="Download" class="{{ $iconBtn }}"><x-lucide-download class="size-[26px]" /></button>
                @endif
                @if ($ownedByMe)
                    <div class="relative" data-playlist-menu-wrapper>
                        <button type="button" data-playlist-menu-btn aria-label="More options for {{ $playlist->title }}" aria-expanded="false" class="{{ $iconBtn }}">
                            <x-lucide-ellipsis class="size-7" />
                        </button>
                        <div data-playlist-menu class="hidden absolute left-0 top-full z-40 mt-2 w-48 rounded-md border border-border bg-card p-1 shadow-xl">
                            <button type="button" data-open-edit-playlist class="flex w-full items-center gap-2.5 rounded px-3 py-2 text-left text-sm text-white transition hover:bg-white/10">
                                <x-lucide-pencil class="size-4 text-text-secondary" />
                                Edit details
                            </button>
                            <button type="button" data-open-delete-playlist class="flex w-full items-center gap-2.5 rounded px-3 py-2 text-left text-sm text-red-400 transition hover:bg-white/10">
                                <x-lucide-trash-2 class="size-4" />
                                Delete playlist
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            @if ($hasSongs)
                <button type="button" class="flex items-center gap-2 text-sm font-semibold text-text-secondary transition-colors hover:text-white">
                    List <x-lucide-list class="size-[18px]" />
                </button>
            @endif
        </div>
    </div>

    @if ($hasSongs)
        <section class="px-2 md:px-6" aria-label="Tracklist">
            <x-track-list-header class="mb-2" />
            <div data-play-queue class="flex flex-col">
                @foreach ($songs as $song)
                    <x-track-row :song="$song" :index="$song->pivot->position ?? $loop->iteration"
                        :playing="$song->id === $nowPlaying?->id"
                        :meta="Format::dateAdded($song->pivot->created_at ?? null)"
                        :remove-action="($isOwner ?? false) ? route('playlists.songs.destroy', [$playlist, $song]) : null" />
                @endforeach
            </div>
        </section>
    @else
        <section class="px-4 pb-6 md:px-6 md:pb-10">
            <div class="hidden h-px bg-border md:block"></div>
            <x-empty-state icon="music" title="This playlist is empty" message="Find songs you love and add them here."
                class="mx-auto mt-6 max-w-[420px] md:mt-12">
                <x-button variant="primary" icon="search" :href="($isOwner ?? false) ? '#playlist-song-search' : route('search')">Find songs</x-button>
            </x-empty-state>
        </section>
    @endif

    @php
        $owner = $isOwner ?? false;
        $searching = $owner && filled($search ?? null);
        $suggestions = $searching ? $availableSongs : $recommended;
    @endphp

    @if ($owner || $recommended->isNotEmpty())
        <section class="flex flex-col gap-4 px-2 pt-6 pb-10 md:px-6" aria-label="Recommended">
            @if ($searching)
                <x-section-header title="Search results" :href="route('playlists.show', $playlist)" link-text="Clear" class="px-2 md:px-0"
                    :eyebrow="'Results for “'.$search.'”'" />
            @else
                <x-section-header title="Recommended" :href="route('playlists.show', $playlist)" link-text="Refresh" class="px-2 md:px-0"
                    :eyebrow="$hasSongs ? 'Based on what\'s in this playlist' : 'Popular with listeners like you'" />
            @endif

            @if ($owner)
                <form method="GET" action="{{ route('playlists.show', $playlist) }}" role="search" class="flex max-w-[440px] gap-2 px-2 md:px-0">
                    <input id="playlist-song-search" type="search" name="q" value="{{ $search }}" placeholder="Search for songs or artists" autocomplete="off"
                        class="h-10 w-full min-w-0 rounded-md border border-border bg-card px-3.5 text-sm text-white placeholder:text-text-secondary focus:border-accent focus:outline-none">
                    <x-button type="submit" variant="secondary">Search</x-button>
                </form>
            @endif

            <div class="flex flex-col">
                @forelse ($suggestions as $song)
                    <x-track-suggestion :song="$song" :index="$loop->iteration"
                        :add-action="$owner ? route('playlists.songs.store', $playlist) : null" />
                @empty
                    <p class="px-2 text-sm text-text-secondary md:px-4">
                        {{ $searching ? 'No songs match your search.' : 'Every available song is already in this playlist.' }}
                    </p>
                @endforelse
            </div>
        </section>
    @endif

    @if ($ownedByMe)
        <div id="edit-playlist-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-white">Edit details</h2>
                    <button type="button" data-close-playlist-modal class="text-text-secondary transition hover:text-white" aria-label="Close">
                        <x-lucide-x class="size-5" />
                    </button>
                </div>

                <form method="POST" action="{{ route('playlists.update', $playlist) }}" enctype="multipart/form-data" class="flex flex-col gap-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit-playlist-title" class="mb-1.5 block text-xs font-semibold text-text-secondary">Nama playlist</label>
                        <input id="edit-playlist-title" type="text" name="title" value="{{ old('title', $playlist->title) }}" required maxlength="120"
                            class="h-10 w-full rounded-md border border-border bg-black/40 px-3.5 text-sm text-white placeholder:text-text-secondary focus:border-accent focus:outline-none">
                    </div>

                    <div>
                        <label for="edit-playlist-desc" class="mb-1.5 block text-xs font-semibold text-text-secondary">Deskripsi (opsional)</label>
                        <textarea id="edit-playlist-desc" name="description" rows="3" maxlength="500" placeholder="Tambahkan deskripsi playlist..."
                            class="w-full rounded-md border border-border bg-black/40 p-3 text-sm text-white placeholder:text-text-secondary focus:border-accent focus:outline-none">{{ old('description', $playlist->description) }}</textarea>
                    </div>

                    <div>
                        <label for="edit-playlist-cover" class="mb-1.5 block text-xs font-semibold text-text-secondary">Ganti cover (opsional)</label>
                        <input id="edit-playlist-cover" type="file" name="cover" accept="image/png,image/jpeg,image/webp"
                            class="block w-full text-xs text-text-secondary file:mr-3 file:rounded-md file:border-0 file:bg-white/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-white/20">
                    </div>

                    <label class="flex items-center gap-2 text-sm text-white">
                        <input type="checkbox" name="is_public" value="1" @checked($playlist->is_public) class="size-4 rounded border-border accent-accent">
                        Public playlist
                    </label>

                    <div class="mt-2 flex justify-end gap-2.5">
                        <button type="button" data-close-playlist-modal class="rounded-full border border-border px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10">
                            Batal
                        </button>
                        <button type="submit" class="rounded-full bg-accent px-5 py-2 text-sm font-semibold text-black transition hover:brightness-110">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div id="delete-playlist-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/75 p-4 backdrop-blur-xs">
            <div class="w-full max-w-sm rounded-xl border border-border bg-card p-6 shadow-2xl">
                <h2 class="text-lg font-bold text-white">Delete from Your Library?</h2>
                <p class="mt-2 text-sm text-text-secondary">
                    Playlist <span class="font-semibold text-white">{{ $playlist->title }}</span> akan dihapus permanen dari pustaka kamu.
                </p>

                <form method="POST" action="{{ route('playlists.destroy', $playlist) }}" class="mt-5 flex justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button type="button" data-close-playlist-modal class="rounded-full border border-border px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10">
                        Batal
                    </button>
                    <button type="submit" class="rounded-full bg-red-500 px-5 py-2 text-sm font-semibold text-white transition hover:bg-red-600">
                        Delete
                    </button>
                </form>
            </div>
        </div>

        <script data-navigate-rerun>
            (() => {
                const wrappers = document.querySelectorAll('[data-playlist-menu-wrapper]');
                const editModal = document.getElementById('edit-playlist-modal');
                const deleteModal = document.getElementById('delete-playlist-modal');

                const closeMenus = () => {
                    document.querySelectorAll('[data-playlist-menu]').forEach((menu) => menu.classList.add('hidden'));
                    document.querySelectorAll('[data-playlist-menu-btn]').forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
                };

                const openModal = (modal) => {
                    closeMenus();
                    if (!modal) return;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                };

                const closeModals = () => {
                    [editModal, deleteModal].forEach((modal) => {
                        if (!modal) return;
                        modal.classList.add('hidden');
                        modal.classList.remove('flex');
                    });
                };

                wrappers.forEach((wrapper) => {
                    const btn = wrapper.querySelector('[data-playlist-menu-btn]');
                    const menu = wrapper.querySelector('[data-playlist-menu]');
                    if (!btn || !menu) return;

                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const isHidden = menu.classList.contains('hidden');
                        closeMenus();
                        if (isHidden) {
                            menu.classList.remove('hidden');
                            btn.setAttribute('aria-expanded', 'true');
                        }
                    });
                });

                document.querySelectorAll('[data-open-edit-playlist]').forEach((btn) => {
                    btn.addEventListener('click', () => openModal(editModal));
                });

                document.querySelectorAll('[data-open-delete-playlist]').forEach((btn) => {
                    btn.addEventListener('click', () => openModal(deleteModal));
                });

                document.querySelectorAll('[data-close-playlist-modal]').forEach((btn) => {
                    btn.addEventListener('click', closeModals);
                });

                [editModal, deleteModal].forEach((modal) => {
                    modal?.addEventListener('click', (e) => {
                        if (e.target === modal) closeModals();
                    });
                });

                document.addEventListener('click', closeMenus);
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        closeMenus();
                        closeModals();
                    }
                });
            })();
        </script>
    @endif
@endsection