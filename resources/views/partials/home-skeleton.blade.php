<div aria-hidden="true">
    <section class="px-4 pt-1 pb-3 md:px-6 md:pt-2 md:pb-6">
        <div class="-mx-4 mb-4 flex gap-3 px-4 pt-1 md:hidden">
            @foreach (range(1, 4) as $item)
                <div class="relative h-8 w-16 shrink-0 overflow-hidden rounded-full bg-card">
                    <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                </div>
            @endforeach
        </div>

        <div class="relative h-8 w-48 overflow-hidden rounded bg-skeleton md:h-9 md:w-72">
            <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
        </div>

        <div class="mt-5 hidden gap-2 md:flex">
            @foreach (range(1, 6) as $item)
                <div class="relative h-8 w-16 overflow-hidden rounded-full bg-card">
                    <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="flex flex-col gap-6 px-4 pb-6 md:gap-10 md:px-6 md:pt-2">
        <section class="flex flex-col gap-4">
            <div class="relative hidden h-6 w-40 overflow-hidden rounded bg-skeleton md:block">
                <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
            </div>
            <div class="grid grid-cols-2 gap-2 md:gap-3 xl:grid-cols-4 max-md:[&>*:nth-child(n+7)]:hidden md:max-xl:[&>*:nth-child(n+5)]:hidden">
                @foreach (range(1, 8) as $item)
                    <div class="flex h-12 overflow-hidden rounded-md bg-card md:h-14">
                        <div class="relative size-12 shrink-0 overflow-hidden bg-card-hover md:size-14">
                            <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                        </div>
                        <div class="relative my-auto ml-3 h-3 w-2/5 overflow-hidden rounded bg-skeleton">
                            <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="flex flex-col gap-3 md:gap-4">
            <div class="relative h-6 w-36 overflow-hidden rounded bg-skeleton">
                <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
            </div>
            <div class="hidden h-56 items-center gap-6 rounded-lg bg-card p-6 md:flex">
                <div class="relative size-40 shrink-0 overflow-hidden rounded-md bg-card-hover">
                    <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                </div>
                <div class="flex flex-1 flex-col gap-3">
                    @foreach ([40, 72, 52] as $width)
                        <div class="relative h-4 overflow-hidden rounded bg-skeleton" style="width: {{ $width }}%">
                            <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                        </div>
                    @endforeach
                    <div class="mt-3 flex gap-3">
                        <div class="relative h-10 w-24 overflow-hidden rounded-full bg-card-hover"><div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div></div>
                        <div class="relative h-10 w-32 overflow-hidden rounded-full bg-card-hover"><div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div></div>
                    </div>
                </div>
            </div>
            <div class="flex gap-3.5 overflow-hidden md:hidden">
                @foreach (range(1, 4) as $item)
                    <x-music-card-skeleton />
                @endforeach
            </div>
        </section>

        <section class="flex flex-col gap-3 md:gap-4">
            <div class="relative h-6 w-44 overflow-hidden rounded bg-skeleton">
                <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
            </div>
            @foreach (range(1, 5) as $item)
                <div class="flex h-14 items-center gap-3">
                    <div class="relative size-10 overflow-hidden rounded bg-card-hover">
                        <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                    </div>
                    <div class="flex flex-1 flex-col gap-2">
                        <div class="relative h-3 w-2/5 overflow-hidden rounded bg-skeleton">
                            <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                        </div>
                        <div class="relative h-3 w-1/4 overflow-hidden rounded bg-card-hover">
                            <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </section>

        @foreach (['Featured Albums', 'Featured Playlists', 'Recommended Artists', 'Recommended Music'] as $heading)
            <section class="flex flex-col gap-3 md:gap-4">
                <div class="relative h-6 w-40 overflow-hidden rounded bg-skeleton">
                    <div class="absolute inset-0 motion-safe:animate-shimmer bg-linear-to-r from-transparent via-white/6 to-transparent"></div>
                </div>
                <div class="flex gap-3.5 overflow-hidden md:grid md:grid-cols-4 md:gap-3 xl:grid-cols-6">
                    @foreach (range(1, 6) as $item)
                        <x-music-card-skeleton :circle="$heading === 'Recommended Artists'" />
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
