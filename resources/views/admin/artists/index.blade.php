@extends('layouts.admin')

@section('title', 'Artists')
@section('breadcrumb', 'Catalog / Artists')
@section('heading', 'Artists')

@section('content')
    <form method="GET" class="mb-6 flex flex-wrap items-center gap-2.5">
        <x-admin.search-input placeholder="Search artists" />
        <x-admin.filter-select name="genre" placeholder="All genres" :value="request('genre')" :options="$genres->pluck('name', 'slug')" />
        <x-admin.filter-select name="verification" placeholder="Verification" :value="request('verification')" :options="['verified' => 'Verified', 'pending' => 'Pending']" />
        <div class="ml-auto flex items-center gap-4">
            <span class="text-sm text-text-secondary">{{ number_format($artists->total()) }} artists</span>
            <x-admin.add-button modal="artist-modal">Add Artist</x-admin.add-button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-[10px] border border-border bg-content">
        <table class="w-full min-w-[920px] text-left">
            <thead class="border-b border-border text-xs tracking-[0.06em] text-text-secondary uppercase">
                <tr>
                    <th class="px-5 py-4 font-semibold">Artist</th>
                    <th class="px-3 py-4 font-semibold">Main genre</th>
                    <th class="px-3 py-4 font-semibold">Albums</th>
                    <th class="px-3 py-4 font-semibold">Songs</th>
                    <th class="px-3 py-4 font-semibold">Monthly listeners</th>
                    <th class="px-3 py-4 font-semibold">Status</th>
                    <th class="py-4 pr-5 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($artists as $artist)
                    @php
                        $genre = $mainGenres[$artist->id] ?? null;
                        $record = ['name' => $artist->name, 'monthly_listeners' => $artist->monthly_listeners, 'is_verified' => $artist->is_verified, 'cover' => $artist->photo_url];
                    @endphp
                    <tr class="transition hover:bg-white/[0.02]">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <x-cover :src="$artist->photo_url" :art="$artist->artwork" :seed="$artist->name" artist class="size-10 rounded-full" />
                                <span class="text-[15px] font-semibold">{{ $artist->name }}</span>
                                @if ($artist->is_verified)
                                    <x-lucide-badge-check class="size-[18px] fill-accent text-black" aria-label="Verified" />
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            @if ($genre)
                                <x-admin.pill :color="$genre->accent()">{{ $genre->name }}</x-admin.pill>
                            @else
                                <span class="text-sm text-muted">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-sm text-text-secondary">{{ $artist->albums_count }}</td>
                        <td class="px-3 py-3 text-sm text-text-secondary">{{ $artist->songs_count }}</td>
                        <td class="px-3 py-3 text-sm text-text-secondary tabular-nums">{{ number_format($artist->monthly_listeners) }}</td>
                        <td class="px-3 py-3"><x-admin.status :value="$artist->is_verified ? 'verified' : 'pending'" /></td>
                        <td class="py-3 pr-5">
                            <div class="flex justify-end gap-2">
                                <x-admin.icon-button icon="pencil" label="Edit {{ $artist->name }}" data-open-modal="artist-modal" data-mode="edit"
                                    data-action="{{ route('admin.artists.update', $artist) }}" data-id="{{ $artist->id }}" data-record="{{ json_encode($record) }}" />
                                <x-admin.icon-button icon="trash-2" label="Delete {{ $artist->name }}" danger
                                    data-confirm-action="{{ route('admin.artists.destroy', $artist) }}"
                                    data-confirm-title="Delete {{ $artist->name }}?"
                                    data-confirm-body="{{ $artist->name }} and all of their {{ $artist->albums_count }} albums and {{ $artist->songs_count }} songs will be permanently removed. This action cannot be undone."
                                    data-confirm-label="Delete artist" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-16 text-center text-sm text-text-secondary">Tidak ada artis yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.table-footer :paginator="$artists" noun="artists" />
@endsection

@push('modals')
    <x-admin.modal id="artist-modal" title="Add new artist" edit-title="Edit artist" subtitle="Artist profile shown to listeners." :action="route('admin.artists.store')" submit="Save artist" width="w-[560px]" files>
        <div class="flex items-center gap-4">
            <label class="relative block size-20 shrink-0 cursor-pointer overflow-hidden rounded-full bg-card">
                <input type="file" name="photo" accept="image/png,image/jpeg" data-cover-input data-max-size="{{ 5 * 1024 * 1024 }}" class="sr-only">
                <img data-cover-preview alt="" hidden class="absolute inset-0 size-full object-cover">
                <span data-cover-empty class="absolute inset-0 flex items-center justify-center text-muted"><x-lucide-image class="size-6" /></span>
            </label>
            <div>
                <p class="text-sm font-semibold">Profile photo</p>
                <p class="text-xs text-text-secondary">JPG/PNG · optional</p>
            </div>
        </div>
        <x-admin.field label="Artist name" name="name" placeholder="Luna Arden" />
        <x-admin.field label="Monthly listeners" name="monthly_listeners" type="number" value="0" />
        <x-admin.toggle name="is_verified" label="Verified artist" hint="Shows the blue check next to the artist name." :checked="false" />
    </x-admin.modal>
@endpush
