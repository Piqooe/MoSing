<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#121212">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · MoSing Admin</title>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-bg font-sans text-white antialiased">
    @php
        $nav = [
            'Management' => [
                ['Dashboard', 'admin.dashboard', 'layout-grid', 'admin.dashboard'],
                ['Songs', 'admin.songs.index', 'music', 'admin.songs.*'],
                ['Albums', 'admin.albums.index', 'disc-3', 'admin.albums.*'],
                ['Artists', 'admin.artists.index', 'mic-vocal', 'admin.artists.*'],
                ['Genres', 'admin.genres.index', 'tag', 'admin.genres.*'],
                ['Users', 'admin.users.index', 'users', 'admin.users.*'],
            ],
            'System' => [
                ['Uploads', null, 'upload', null],
                ['Settings', null, 'settings', null],
            ],
        ];
        $pendingSongs = \App\Models\Song::where('status', 'processing')->count();
        $hasNewActivity = \App\Models\AdminActivity::where('created_at', '>=', now()->subDay())->exists();
        $admin = auth()->user();
    @endphp

    <div class="flex min-h-dvh">
        <aside class="sticky top-0 hidden h-dvh w-64 shrink-0 flex-col border-r border-border bg-sidebar p-4 lg:flex">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-2 pt-2 pb-7">
                <span class="flex size-[30px] items-center justify-center rounded-lg bg-accent text-black">
                    <x-lucide-audio-lines class="size-[18px]" />
                </span>
                <span class="text-xl font-bold tracking-tight">MoSing</span>
                <span class="rounded bg-accent/12 px-1.5 py-0.5 text-[10px] font-bold tracking-wider text-accent">ADMIN</span>
            </a>

            <nav class="flex flex-1 flex-col gap-1" aria-label="Admin">
                @foreach ($nav as $group => $items)
                    <p class="px-0 pt-1 pb-1 text-[11px] font-semibold tracking-[0.08em] text-muted uppercase {{ $loop->first ? '' : 'mt-5' }}">{{ $group }}</p>
                    @foreach ($items as [$label, $route, $icon, $pattern])
                        @php $active = $pattern && request()->routeIs($pattern); @endphp
                        @if ($route)
                            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                                class="flex h-10 items-center gap-3 rounded-md border-l-2 px-3 text-sm font-semibold transition {{ $active ? 'border-accent bg-card text-white' : 'border-transparent text-text-secondary hover:bg-card/60 hover:text-white' }}">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-5 {{ $active ? 'text-accent' : '' }}" />
                                <span class="flex-1">{{ $label }}</span>
                                @if ($label === 'Songs' && $pendingSongs > 0)
                                    <span class="min-w-[22px] rounded-full bg-accent px-1.5 text-center text-[11px] font-bold text-black" title="{{ $pendingSongs }} songs processing">{{ $pendingSongs }}</span>
                                @endif
                            </a>
                        @else
                            <span class="flex h-10 cursor-not-allowed items-center gap-3 rounded-md border-l-2 border-transparent px-3 text-sm font-semibold text-text-secondary/60" title="Coming soon">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-5" />
                                <span class="flex-1">{{ $label }}</span>
                                <span class="text-[10px] font-semibold tracking-wide text-muted uppercase">Soon</span>
                            </span>
                        @endif
                    @endforeach
                @endforeach
            </nav>

            <div class="flex items-center gap-3 border-t border-border px-1 pt-4">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-linear-to-br from-accent to-teal-600 text-sm font-bold">{{ $admin->initials() }}</span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ $admin->name }}</p>
                    <p class="truncate text-xs text-text-secondary">Super Admin</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md p-1.5 text-text-secondary transition hover:bg-card hover:text-white" aria-label="Log out" title="Log out">
                        <x-lucide-log-out class="size-[18px]" />
                    </button>
                </form>
            </div>
        </aside>

        <main class="min-w-0 flex-1 px-5 pt-6 pb-12 lg:px-8">
            <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <nav class="flex items-center gap-2 text-[13px] text-text-secondary" aria-label="Breadcrumb">
                        @foreach (array_merge(['Admin'], trim($__env->yieldContent('breadcrumb')) !== '' ? explode('/', $__env->yieldContent('breadcrumb')) : []) as $crumb)
                            @unless ($loop->first)
                                <x-lucide-chevron-right class="size-3.5 text-muted" />
                            @endunless
                            <span @class(['text-white' => $loop->last])>{{ trim($crumb) }}</span>
                        @endforeach
                    </nav>
                    <h1 class="mt-1 text-[28px] font-bold tracking-tight">@yield('heading')</h1>
                </div>

                <div class="flex items-center gap-3">
                    <form action="{{ route('admin.search') }}" method="GET" role="search" class="relative hidden md:block">
                        <x-lucide-search class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-text-secondary" />
                        <input type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="Search songs, artists, users..." aria-label="Search admin"
                            class="h-10 w-80 rounded-lg border border-border bg-card pr-3.5 pl-10 text-sm placeholder:text-text-secondary focus:border-accent focus:outline-none">
                    </form>
                    <a href="{{ route('admin.dashboard') }}#activity" class="relative flex size-10 items-center justify-center rounded-lg bg-card text-white transition hover:bg-card-hover" aria-label="Activity">
                        <x-lucide-bell class="size-[18px]" />
                        @if ($hasNewActivity)
                            <span class="absolute top-2.5 right-2.5 size-1.5 rounded-full bg-danger"></span>
                        @endif
                    </a>
                    <a href="{{ route('home') }}" class="flex h-8 items-center gap-2 rounded-lg border border-outline px-3.5 text-sm font-semibold transition hover:border-white">
                        <x-lucide-eye class="size-4" /> View app
                    </a>
                </div>
            </header>

            @yield('content')
        </main>
    </div>

    <div data-admin-toast role="status" aria-live="polite" @unless (session('toast')) hidden @endunless
        class="fixed top-6 right-8 z-[100] flex min-w-[360px] max-w-[calc(100vw-2rem)] items-center gap-3 rounded-lg border border-border bg-toast px-4 py-3 text-sm font-semibold shadow-[0_8px_24px_rgb(0_0_0/0.55)]">
        <x-lucide-circle-check class="size-5 shrink-0 text-success" />
        <span data-admin-toast-message class="min-w-0 flex-1">{{ session('toast') }}</span>
        <button type="button" data-admin-toast-close aria-label="Dismiss notification" class="shrink-0 text-text-secondary transition hover:text-white">
            <x-lucide-x class="size-4" />
        </button>
    </div>

    <dialog data-confirm-dialog class="m-auto w-[440px] max-w-[calc(100vw-2rem)] rounded-xl border border-border bg-content p-6 text-white backdrop:bg-black/70">
        <span class="flex size-[52px] items-center justify-center rounded-full bg-danger/15 text-danger">
            <x-lucide-trash-2 class="size-6" />
        </span>
        <h2 data-confirm-title class="mt-4 text-xl font-bold"></h2>
        <p data-confirm-body class="mt-3 text-sm leading-[1.55] text-text-secondary"></p>
        <form data-confirm-form method="POST" class="mt-6 grid grid-cols-2 gap-3">
            @csrf
            <input type="hidden" name="_method" value="DELETE">
            <div data-confirm-extra hidden></div>
            <button type="button" data-close-dialog class="h-10 rounded-lg border border-outline text-sm font-semibold transition hover:border-white">Cancel</button>
            <button type="submit" data-confirm-submit class="h-10 rounded-lg bg-danger text-sm font-semibold transition hover:brightness-110">Delete</button>
        </form>
    </dialog>

    @stack('modals')
</body>
</html>
