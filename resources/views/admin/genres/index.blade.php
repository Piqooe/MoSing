@extends('layouts.admin')

@section('title', 'Genres')
@section('breadcrumb', 'Catalog / Genres')
@section('heading', 'Genres')

@section('content')
    <form method="GET" class="mb-6 flex flex-wrap items-center gap-2.5">
        <x-admin.search-input placeholder="Search genres" />
        <x-admin.filter-select name="sort" :value="$sort" :options="\App\Http\Controllers\Admin\GenreController::SORTS" prefix="Sort: " />
        <div class="ml-auto flex items-center gap-4">
            <span class="text-sm text-text-secondary">{{ $genres->count() }} {{ Str::plural('genre', $genres->count()) }}</span>
            <x-admin.add-button modal="genre-modal">Add Genre</x-admin.add-button>
        </div>
    </form>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($genres as $genre)
            @php $color = $genre->accent(); @endphp
            <article class="relative overflow-hidden rounded-[10px] border border-border bg-content p-5 pt-6">
                <span class="absolute inset-x-0 top-0 h-1" style="background: {{ $color }}"></span>
                <div class="flex items-start justify-between">
                    <span class="flex size-11 items-center justify-center rounded-lg" style="background: color-mix(in srgb, {{ $color }} 22%, transparent); color: color-mix(in srgb, {{ $color }} 70%, white)">
                        <x-lucide-tag class="size-5" />
                    </span>
                    <div class="flex gap-2">
                        <x-admin.icon-button icon="pencil" label="Edit {{ $genre->name }}" data-open-modal="genre-modal" data-mode="edit"
                            data-action="{{ route('admin.genres.update', $genre) }}" data-id="{{ $genre->id }}" data-record="{{ json_encode(['name' => $genre->name, 'color' => $color]) }}" />
                        <x-admin.icon-button icon="trash-2" label="Delete {{ $genre->name }}" danger
                            data-confirm-action="{{ route('admin.genres.destroy', $genre) }}"
                            data-confirm-title="Delete {{ $genre->name }}?"
                            data-confirm-body="{{ number_format($genre->songs_count) }} songs will lose this genre but stay in the catalog. This action cannot be undone."
                            data-confirm-label="Delete genre" />
                    </div>
                </div>
                <h2 class="mt-4 text-lg font-bold">{{ $genre->name }}</h2>
                <p class="mt-1 text-[13px] text-text-secondary">{{ number_format($genre->songs_count) }} {{ Str::plural('song', $genre->songs_count) }} · {{ number_format($genre->albums_count) }} {{ Str::plural('album', $genre->albums_count) }}</p>
            </article>
        @endforeach

        <button type="button" data-open-modal="genre-modal" data-mode="create"
            class="flex min-h-[148px] flex-col items-center justify-center rounded-[10px] border-2 border-dashed border-outline p-5 text-center transition hover:border-accent">
            <span class="flex size-11 items-center justify-center rounded-full bg-accent/12 text-accent"><x-lucide-plus class="size-5" /></span>
            <span class="mt-3 text-[15px] font-semibold">Add new genre</span>
            <span class="mt-1 text-xs text-text-secondary">Create a genre with name and colour</span>
        </button>
    </div>
@endsection

@push('modals')
    <x-admin.modal id="genre-modal" title="Add new genre" edit-title="Edit genre" :action="route('admin.genres.store')" submit="Save genre" width="w-[440px]">
        <x-admin.field label="Genre name" name="name" placeholder="City Pop" />
        <label class="flex flex-col gap-2">
            <span class="text-sm font-semibold">Colour</span>
            <span class="flex items-center gap-3">
                <input type="color" name="color" data-field="color" value="{{ old('color', '#00BFFF') }}" class="h-11 w-16 cursor-pointer rounded-lg border border-border bg-card p-1">
                <span class="text-xs text-text-secondary">Used for the card stripe and genre badges.</span>
            </span>
        </label>
    </x-admin.modal>
@endpush
