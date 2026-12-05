@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <div class="min-h-full">
        <div data-home-loading role="status" aria-live="polite">
            <span class="sr-only">Loading your Home feed</span>
            @include('partials.home-skeleton')
        </div>

        <div data-home-content data-home-url="{{ route('home.content') }}" aria-busy="true" hidden></div>

        <div data-home-error class="mx-4 my-8 flex flex-col items-center gap-3 text-center" role="alert" hidden>
            <p class="text-sm text-text-secondary">We couldn't load Home. Check your connection and try again.</p>
            <button type="button" data-home-retry class="rounded-full bg-card px-4 py-2 text-sm font-semibold hover:bg-card-hover">
                Try again
            </button>
        </div>
    </div>
@endsection
