@extends('layouts.admin')

@section('title', 'Dashboard')
@section('breadcrumb', 'Overview')
@section('heading', 'Dashboard')

@php
    use Illuminate\Support\Number;

    $when = fn ($date) => match (true) {
        $date->isToday() => $date->diffForHumans(),
        $date->isYesterday() => 'Yesterday',
        default => $date->format('M j, Y'),
    };
    $activityIcons = [
        'upload' => ['upload', 'text-accent bg-accent/12'],
        'user' => ['user-plus', 'text-success bg-success/12'],
        'warning' => ['circle-alert', 'text-warning bg-warning/12'],
        'delete' => ['trash-2', 'text-danger bg-danger/12'],
        'update' => ['pencil', 'text-accent bg-accent/12'],
    ];
@endphp

@section('content')
    <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Summary">
        @foreach ($stats as $stat)
            <article class="rounded-[10px] border border-border bg-content p-5">
                <div class="flex items-start justify-between">
                    <span class="flex size-10 items-center justify-center rounded-lg bg-accent/12 text-accent">
                        <x-dynamic-component :component="'lucide-'.$stat['icon']" class="size-5" />
                    </span>
                    <x-admin.pill :tone="$stat['growth'] < 0 ? 'red' : 'green'">
                        <x-dynamic-component :component="$stat['growth'] < 0 ? 'lucide-trending-down' : 'lucide-trending-up'" class="size-3.5" />
                        {{ $stat['growth'] < 0 ? '' : '+' }}{{ $stat['growth'] }}%
                    </x-admin.pill>
                </div>
                <p class="mt-5 text-[32px] leading-none font-bold">{{ number_format($stat['value']) }}</p>
                <p class="mt-2 text-sm text-text-secondary">{{ $stat['label'] }}</p>
                <p class="mt-4 text-xs text-muted">vs. last month</p>
            </article>
        @endforeach
    </section>

    <div class="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="flex min-w-0 flex-col gap-8">
            <section class="rounded-[10px] border border-border bg-content p-6" aria-labelledby="streams-title">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 id="streams-title" class="text-base font-bold">Streams overview</h2>
                        <p class="mt-1 flex items-baseline gap-3">
                            <span class="text-2xl font-bold">{{ Number::abbreviate($streams['total'], 1) }}</span>
                            <span class="text-[13px] font-semibold {{ $streams['growth'] < 0 ? 'text-danger' : 'text-success' }}">
                                {{ $streams['growth'] < 0 ? '' : '+' }}{{ $streams['growth'] }}% {{ $streams['periodLabel'] }}
                            </span>
                        </p>
                    </div>
                    <nav class="flex rounded-lg bg-card p-1" aria-label="Range">
                        @foreach (\App\Http\Controllers\Admin\DashboardController::RANGES as $key => $label)
                            <a href="{{ route('admin.dashboard', ['range' => $key]) }}" @if ($range === $key) aria-current="true" @endif
                                class="rounded-md px-3 py-1.5 text-xs font-bold transition {{ $range === $key ? 'bg-accent text-black' : 'text-text-secondary hover:text-white' }}">{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>

                <div class="mt-8 flex gap-3">
                    <div class="flex h-[150px] flex-col justify-between pb-0 text-right text-[11px] text-muted" aria-hidden="true">
                        @foreach ([1, 0.75, 0.5, 0.25, 0] as $tick)
                            <span class="-my-1.5">{{ Number::abbreviate($streams['max'] * $tick) }}</span>
                        @endforeach
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="relative h-[150px]">
                            @foreach ([0, 25, 50, 75, 100] as $line)
                                <span class="absolute inset-x-0 border-t border-border" style="bottom: {{ $line }}%"></span>
                            @endforeach
                            <ol class="absolute inset-0 flex items-end [&:has(li:not(:last-child):hover)_[data-latest]]:hidden {{ $streams['bars']->count() > 12 ? 'gap-1' : 'gap-3 px-3' }}">
                                @foreach ($streams['bars'] as $bar)
                                    @php $pct = max(1, $streams['max'] > 0 ? $bar['value'] / $streams['max'] * 100 : 0); @endphp
                                    <li class="group flex h-full flex-1 items-end justify-center">
                                        <div class="relative flex w-full max-w-[26px] justify-center" style="height: {{ $pct }}%">
                                            <span class="size-full rounded-t-[3px] transition {{ $loop->last ? 'bg-accent' : 'bg-[#0e3a52] group-hover:bg-accent/70' }}"></span>
                                            <span class="pointer-events-none absolute bottom-full z-10 mb-2 rounded-md bg-[#2a2a2a] px-2.5 py-1.5 text-left whitespace-nowrap shadow-lg {{ $loop->last ? 'block' : 'hidden group-hover:block' }} {{ $loop->remaining < 2 ? 'right-0' : '' }}" @if ($loop->last) data-latest @endif>
                                                <span class="block text-[11px] text-text-secondary">{{ $bar['tooltip'] }}</span>
                                                <span class="block text-[13px] font-bold">{{ Number::abbreviate($bar['value'], 1) }} streams</span>
                                            </span>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                        <ol class="mt-2 flex {{ $streams['bars']->count() > 12 ? 'gap-1' : 'gap-3 px-3' }} text-center text-[11px] text-muted" aria-hidden="true">
                            @foreach ($streams['bars'] as $bar)
                                <li class="flex-1 {{ $loop->last ? 'text-white' : '' }} {{ $streams['bars']->count() > 12 && $loop->index % 3 !== 2 && ! $loop->last ? 'invisible' : '' }}">{{ $bar['label'] }}</li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </section>

            <section aria-labelledby="recent-title">
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="recent-title" class="text-lg font-bold">Recent uploads</h2>
                    <a href="{{ route('admin.songs.index', ['sort' => 'newest']) }}" class="text-[13px] font-semibold text-accent hover:underline">View all songs</a>
                </div>
                <div class="overflow-x-auto rounded-[10px] border border-border bg-content">
                    <table class="w-full min-w-[640px] text-left">
                        <thead class="border-b border-border text-xs font-semibold tracking-[0.06em] text-text-secondary uppercase">
                            <tr>
                                <th class="px-5 py-4 font-semibold">Song</th>
                                <th class="px-3 py-4 font-semibold">Genre</th>
                                <th class="px-3 py-4 font-semibold">Uploaded</th>
                                <th class="px-3 py-4 font-semibold">Status</th>
                                <th class="w-16"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($recentSongs as $song)
                                <tr class="transition hover:bg-white/[0.02]">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <x-cover :src="$song->cover_url" :art="$song->artwork" :seed="$song->title" class="size-10 rounded" />
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold">{{ $song->title }}</p>
                                                <p class="truncate text-xs text-text-secondary">{{ $song->artist?->name }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        @if ($song->category)
                                            <x-admin.pill :color="$song->category->accent()">{{ $song->category->name }}</x-admin.pill>
                                        @else
                                            <span class="text-sm text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-sm text-text-secondary">{{ $when($song->created_at) }}</td>
                                    <td class="px-3 py-3"><x-admin.status :value="$song->status" /></td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.songs.index', ['q' => $song->title]) }}" class="inline-flex size-8 items-center justify-center rounded-full bg-white/6 text-text-secondary transition hover:bg-white/12 hover:text-white" aria-label="Manage {{ $song->title }}">
                                            <x-lucide-ellipsis class="size-4" />
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-text-secondary">Belum ada lagu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="flex flex-col gap-6">
            <section class="rounded-[10px] border border-border bg-content p-6" aria-labelledby="genres-title">
                <div class="flex items-center justify-between">
                    <h2 id="genres-title" class="text-base font-bold">Top genres</h2>
                    <span class="text-xs text-text-secondary">By streams</span>
                </div>
                <ul class="mt-5 flex flex-col gap-5">
                    @forelse ($topGenres as $genre)
                        <li>
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-semibold">{{ $genre['name'] }}</span>
                                <span class="text-xs text-text-secondary">{{ $genre['percent'] }}%</span>
                            </div>
                            <div class="mt-2 h-1.5 rounded-full bg-white/10">
                                <div class="h-full rounded-full" style="width: {{ $genre['percent'] }}%; background: {{ $genre['color'] }}"></div>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Belum ada data genre.</li>
                    @endforelse
                </ul>
            </section>

            <section id="activity" class="scroll-mt-6 rounded-[10px] border border-border bg-content p-6" aria-labelledby="activity-title">
                <h2 id="activity-title" class="text-base font-bold">Activity</h2>
                <ul class="mt-5 flex flex-col gap-4">
                    @forelse ($activities as $activity)
                        @php [$icon, $tone] = $activityIcons[$activity->type] ?? $activityIcons['update']; @endphp
                        <li class="flex gap-3">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full {{ $tone }}">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-4" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[13px] leading-snug">{{ $activity->message }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $activity->created_at->isYesterday() ? 'Yesterday' : $activity->created_at->diffForHumans(short: true) }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-text-secondary">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
