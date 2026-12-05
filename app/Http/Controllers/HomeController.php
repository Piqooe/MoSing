<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\User;
use App\Support\DummyMusic;
use App\Support\Format;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    private function resolveUser(): User
    {
        $user = Auth::user();

        if ($user) {
            return $user;
        }

        if (Schema::hasTable('users')) {
            $user = User::query()->first();

            if ($user) {
                return $user;
            }
        }

        return new User([
            'name' => 'Guest User',
            'avatar_url' => null,
        ]);
    }

    public function index(): View
    {
        return view('home');
    }

    public function content(): View
    {
        return view('partials.home-content', $this->homeData());
    }

    private function homeData(): array
    {
        $user = $this->resolveUser();

        $albums = Album::with('artist')
            ->withCount('songs')
            ->withSum('songs as total_duration', 'duration')
            ->get()
            ->keyBy('slug');

        $playlists = Playlist::with('user')
            ->withCount('songs')
            ->get()
            ->keyBy('slug');

        $artists = Artist::all()->keyBy('slug');

        $popularSongs = Song::with(['artist', 'album'])
            ->orderByDesc('plays')
            ->take(5)
            ->get();

        $quick = fn (string $type, object $item, bool $playing = false) => (object) [
            'type' => $type,
            'title' => $item->title,
            'cover_url' => $item->cover_url,
            'artwork' => (array) $item->artwork,
            'is_playing' => $playing,
        ];

        $recentlyPlayed = collect([
            isset($playlists['chill-vibes']) ? $quick('playlist', $playlists['chill-vibes'], true) : null,
            isset($albums['midnight-echoes']) ? $quick('album', $albums['midnight-echoes']) : null,
            (object) ['type' => 'liked', 'title' => 'Liked Songs', 'cover_url' => null, 'artwork' => null, 'is_playing' => false],
            isset($playlists['focus-flow']) ? $quick('playlist', $playlists['focus-flow']) : null,
            isset($albums['senja-di-kota']) ? $quick('album', $albums['senja-di-kota']) : null,
            isset($playlists['late-night-drive']) ? $quick('playlist', $playlists['late-night-drive']) : null,
            isset($albums['neon-horizon']) ? $quick('album', $albums['neon-horizon']) : null,
            isset($playlists['indie-pagi']) ? $quick('playlist', $playlists['indie-pagi']) : null,
        ])->filter()->values();

        $newRelease = $albums['electric-bloom'] ?? $albums->first() ?? (object) [
            'title' => 'No releases yet',
            'cover_url' => null,
            'artwork' => ['pattern' => 'orb', 'palette' => 'violet'],
            'artist' => (object) ['name' => 'MoSing'],
            'type' => 'Album',
            'release_year' => now()->year,
            'songs_count' => 0,
            'total_duration' => 0,
            'description' => null,
        ];

        $pick = fn ($collection, array $slugs) => collect($slugs)
            ->map(fn ($slug) => $collection[$slug] ?? null)
            ->filter()
            ->values();

        return [
            'user' => $user,
            'greeting' => Format::greeting(),
            'genres' => ['All', 'Pop', 'Indie', 'Lo-fi', 'Jazz', 'Podcasts'],
            'mobileFilters' => ['All', 'Music', 'Playlists', 'Podcasts'],
            'recentlyPlayed' => $recentlyPlayed,
            'newRelease' => $newRelease,
            'newReleases' => $pick($albums, ['electric-bloom', 'quiet-storms', 'lost-in-tokyo', 'velvet-nights', 'wildflower-season', 'after-rain']),
            'popularSongs' => $popularSongs,
            'featuredAlbums' => $pick($albums, ['midnight-echoes', 'neon-horizon', 'golden-hour-drive', 'ocean-letters', 'paper-planets', 'senja-di-kota']),
            'featuredPlaylists' => $playlists->values(),
            'recommendedArtists' => $pick($artists, ['luna-arden', 'sora-malik', 'nova', 'elio-hart', 'nadia-rae', 'aruna']),
            'recommendedMusic' => $pick($albums, ['electric-bloom', 'quiet-storms', 'lost-in-tokyo', 'velvet-nights', 'wildflower-season', 'after-rain']),
        ];
    }

    public function likedSongs(): View
    {
        $user = auth()->user() ?? \App\Models\User::where('email', 'alya@mosing.app')->first();

        if ($user && method_exists($user, 'likedSongs')) {
            $songs = $user->likedSongs()
                ->with(['artist', 'album'])
                ->get()
                ->values()
                ->map(function ($song) {
                    $song->is_liked = true;
                    $song->added_at = $song->pivot?->created_at
                        ? $song->pivot->created_at->diffForHumans()
                        : 'Recently added';

                    return $song;
                });
        } else {
            $songs = DummyMusic::songs()->where('is_liked', true)->values()->map(function ($song, $index) {
                $song->added_at = match ($index) {
                    0 => 'Just now',
                    1 => 'Today',
                    2 => 'Yesterday',
                    default => now()->subDays($index * 3)->format('M j, Y'),
                };

                return $song;
            });
        }

        return view('liked-songs', [
            'user' => $this->resolveUser(),
            'songs' => $songs,
            'likedCount' => $songs->count(),
            'totalDuration' => $songs->sum('duration'),
        ]);
    }

    public function uiKit(): View
    {
        return view('ui-kit', DummyMusic::home());
    }
}