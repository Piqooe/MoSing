<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;

class PlayerController extends Controller
{
    public function queue(Request $request): JsonResponse
    {
        $data = $request->validate([
            'songs' => ['nullable', 'string', 'max:2000'],
            'album' => ['nullable', 'integer'],
            'playlist' => ['nullable', 'integer'],
            'artist' => ['nullable', 'integer'],
            'liked' => ['nullable', 'boolean'],
        ]);

        $songs = match (true) {
            filled($data['songs'] ?? null) => $this->byIds($data['songs']),
            filled($data['album'] ?? null) => $this->playable(Album::findOrFail($data['album'])->songs()->getQuery()->orderBy('id')),
            filled($data['playlist'] ?? null) => $this->playable(Playlist::findOrFail($data['playlist'])->songs()->getQuery()),
            filled($data['artist'] ?? null) => $this->playable(Artist::findOrFail($data['artist'])->songs()->getQuery()->orderByDesc('plays')),
            $request->boolean('liked') && $request->user() !== null => $this->playable(
                $request->user()->likedSongs()->getQuery()->orderByDesc('liked_songs.created_at'),
            ),
            default => new Collection,
        };

        $likedIds = $request->user()?->likedSongs()->whereKey($songs->modelKeys())->pluck('songs.id')->all() ?? [];

        return response()->json([
            'data' => $songs->map(fn (Song $song) => $this->payload($song, in_array($song->id, $likedIds, true)))->values(),
        ]);
    }

    private function byIds(string $ids): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $ids)))));
        $songs = $this->playable(Song::whereKey($ids));

        return $songs->sortBy(fn (Song $song) => array_search($song->id, $ids, true))->values();
    }

    private function playable(Builder $query): Collection
    {
        return $query->with(['artist', 'album'])->whereNotNull('songs.audio_url')->get();
    }

    private function payload(Song $song, bool $liked): array
    {
        return [
            'id' => $song->id,
            'title' => $song->title,
            'audio_url' => $song->audio_url,
            'cover_url' => $song->cover_url,
            'duration' => (int) $song->duration,
            'artist' => $song->artist?->name,
            'artist_url' => $song->artist ? route('artists.show', $song->artist) : null,
            'album_url' => $song->album ? route('albums.show', $song->album) : null,
            'is_liked' => $liked,
            'like_url' => route('api.songs.like', $song),
            'cover_html' => Blade::render(
                '<x-cover :src="$src" :art="$art" :seed="$seed" class="size-full" />',
                ['src' => $song->cover_url, 'art' => $song->artwork, 'seed' => $song->album?->title ?? $song->title],
            ),
        ];
    }
}
