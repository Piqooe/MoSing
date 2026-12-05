<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Song;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SongController extends Controller
{
    public function show(Song $song): JsonResponse
    {
        $song->load(['artist', 'album']);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $song->id,
                'title' => $song->title,
                'slug' => $song->slug,
                'audio_url' => $song->audio_url,
                'duration' => $song->duration,
                'plays' => $song->plays,
                'is_liked' => $song->is_liked,
                'cover_url' => $song->cover_url,
                'artwork' => $song->artwork,
                'artist' => $song->artist ? [
                    'id' => $song->artist->id,
                    'name' => $song->artist->name,
                    'slug' => $song->artist->slug,
                ] : null,
                'album' => $song->album ? [
                    'id' => $song->album->id,
                    'title' => $song->album->title,
                    'slug' => $song->album->slug,
                ] : null,
            ],
        ]);
    }

    public function play(Song $song): JsonResponse
    {
        $song->increment('plays');

        return response()->json([
            'status' => 'success',
            'plays' => $song->plays,
        ]);
    }

    public function toggleLike(Request $request, Song $song): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $request->validate([
            'liked' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('liked', $validated)) {
            if ($validated['liked']) {
                $user->likedSongs()->syncWithoutDetaching([$song->id]);
            } else {
                $user->likedSongs()->detach($song->id);
            }

            $isLiked = (bool) $validated['liked'];
        } else {
            $changes = $user->likedSongs()->toggle($song->id);
            $isLiked = count($changes['attached']) > 0;
        }

        return response()->json([
            'status' => 'success',
            'is_liked' => $isLiked,
            'liked_count' => $user->likedSongs()->count(),
        ]);
    }

    public function liked(Request $request): JsonResponse
    {
        $likedSongs = $request->user()
            ->likedSongs()
            ->with(['artist', 'album'])
            ->latest('liked_songs.created_at')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => 'Liked songs retrieved successfully.',
            'total_songs' => $likedSongs->count(),
            'total_duration' => $likedSongs->sum('duration'),
            'data' => $likedSongs,
        ]);
    }
}
