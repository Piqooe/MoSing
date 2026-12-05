@extends('layouts.admin')

@section('title', 'Albums')
@section('breadcrumb', 'Catalog / Albums')
@section('heading', 'Albums')

@php use App\Http\Controllers\Admin\AlbumController; @endphp

@section('content')
    <form method="GET" class="mb-6 flex flex-wrap items-center gap-2.5">
        <x-admin.search-input placeholder="Search albums" />
        <x-admin.filter-select name="artist" placeholder="All artists" :value="request('artist')" :options="$artists->pluck('name', 'slug')" />
        <x-admin.filter-select name="year" placeholder="Release year" :value="request('year')" :options="$years->combine($years)" />
        <x-admin.filter-select name="status" placeholder="All status" :value="request('status')" :options="AlbumController::STATUSES" />
        <div class="ml-auto flex items-center gap-4">
            <span class="text-sm text-text-secondary">{{ number_format($albums->total()) }} albums</span>
            <x-admin.add-button modal="album-modal">Add Album</x-admin.add-button>
        </div>
    </form>

    <div class="grid grid-cols-2 gap-5 md:grid-cols-3 xl:grid-cols-5">
        @forelse ($albums as $album)
            @php
                $record = [
                    'title' => $album->title,
                    'artist_id' => $album->artist_id,
                    'type' => $album->type,
                    'release_year' => $album->release_year,
                    'status' => $album->status,
                    'description' => $album->description,
                    'cover' => $album->cover_url,
                ];
            @endphp
            <article class="rounded-[10px] border border-border bg-content p-3">
                <div class="relative">
                    <x-cover :src="$album->cover_url" :art="$album->artwork" :seed="$album->title" class="aspect-square w-full rounded-md" />
                    <div class="absolute top-2 right-2 flex gap-1.5">
                        <x-admin.icon-button icon="pencil" label="Edit {{ $album->title }}" class="bg-black/75! text-white!"
                            data-open-modal="album-modal" data-mode="edit" data-action="{{ route('admin.albums.update', $album) }}" data-id="{{ $album->id }}" data-record="{{ json_encode($record) }}" />
                        <x-admin.icon-button icon="trash-2" label="Delete {{ $album->title }}" danger class="bg-black/75!"
                            data-confirm-action="{{ route('admin.albums.destroy', $album) }}"
                            data-confirm-title="Delete “{{ $album->title }}”?"
                            data-confirm-body="The album will be removed. Its {{ $album->songs_count }} songs stay in the catalog without an album. This action cannot be undone."
                            data-confirm-label="Delete album" />
                    </div>
                </div>
                <h2 class="mt-3 truncate text-[15px] font-semibold">{{ $album->title }}</h2>
                <p class="truncate text-[13px] text-text-secondary">{{ $album->artist?->name }}</p>
                <div class="mt-3 flex items-center gap-2.5 text-xs whitespace-nowrap text-muted">
                    <span>{{ $album->release_year ?? '—' }}</span>
                    <span>{{ $album->songs_count }} {{ Str::plural('track', $album->songs_count) }}</span>
                    <x-admin.status :value="$album->status" class="ml-auto" />
                </div>
            </article>
        @empty
            <p class="col-span-full py-16 text-center text-sm text-text-secondary">Tidak ada album yang cocok dengan filter.</p>
        @endforelse
    </div>

    <x-admin.table-footer :paginator="$albums" noun="albums" />
@endsection

@push('modals')
    <x-admin.modal id="album-modal" title="Add new album" edit-title="Edit album" subtitle="Fill in the album details and cover." :action="route('admin.albums.store')" submit="Save album" width="w-[600px]" files>
        <div class="flex items-center gap-4">
            <label class="relative block size-24 shrink-0 cursor-pointer overflow-hidden rounded-lg bg-card">
                <input type="file" name="cover" accept="image/png,image/jpeg" data-cover-input data-max-size="{{ 5 * 1024 * 1024 }}" class="sr-only">
                <img data-cover-preview alt="" hidden class="absolute inset-0 size-full object-cover">
                <span data-cover-empty class="absolute inset-0 flex items-center justify-center text-muted"><x-lucide-image class="size-7" /></span>
            </label>
            <div>
                <p class="text-sm font-semibold">Cover image</p>
                <p class="text-xs text-text-secondary">JPG/PNG · click the square to choose. Without a cover, a generated artwork is used.</p>
            </div>
        </div>
        <x-admin.field label="Album title" name="title" placeholder="Midnight Echoes" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="Artist" name="artist_id" :options="$artists->pluck('name', 'id')" placeholder="Choose artist" />
            <x-admin.field label="Type" name="type" :options="array_combine(AlbumController::TYPES, AlbumController::TYPES)" value="Album" />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.field label="Release year" name="release_year" type="number" :value="now()->year" />
            <x-admin.field label="Status" name="status" :options="AlbumController::STATUSES" value="published" />
        </div>
        <x-admin.field label="Description" name="description" type="textarea" placeholder="Optional" />
    </x-admin.modal>
@endpush
