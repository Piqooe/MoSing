@extends('layouts.admin')

@section('title', 'Search')
@section('breadcrumb', 'Search')
@section('heading')
    {{ $q === '' ? 'Search' : 'Results for “'.$q.'”' }}
@endsection

@section('content')
    @php
        $groups = [
            ['Songs', $songs, fn ($s) => [$s->title, $s->artist?->name, route('admin.songs.index', ['q' => $s->title])]],
            ['Artists', $artists, fn ($a) => [$a->name, number_format($a->monthly_listeners).' monthly listeners', route('admin.artists.index', ['q' => $a->name])]],
            ['Users', $users, fn ($u) => [$u->name, $u->email, route('admin.users.index', ['q' => $u->email])]],
        ];
    @endphp

    @if ($q === '')
        <p class="text-sm text-text-secondary">Ketik kata kunci di kolom pencarian di atas.</p>
    @else
        <div class="grid gap-5 lg:grid-cols-3">
            @foreach ($groups as [$label, $items, $row])
                <section class="rounded-[10px] border border-border bg-content p-5">
                    <h2 class="text-base font-bold">{{ $label }} <span class="text-sm font-normal text-muted">{{ $items->count() }}</span></h2>
                    <ul class="mt-3 divide-y divide-border">
                        @forelse ($items as $item)
                            @php [$title, $meta, $url] = $row($item); @endphp
                            <li>
                                <a href="{{ $url }}" class="block py-2.5 hover:text-accent">
                                    <span class="block truncate text-sm font-semibold">{{ $title }}</span>
                                    <span class="block truncate text-xs text-text-secondary">{{ $meta }}</span>
                                </a>
                            </li>
                        @empty
                            <li class="py-2.5 text-sm text-muted">Tidak ada hasil.</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
@endsection
