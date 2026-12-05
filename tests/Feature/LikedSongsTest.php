<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LikedSongsTest extends TestCase
{
    use RefreshDatabase;

    private function song(string $title): Song
    {
        $artist = Artist::create([
            'name' => 'Luna Arden',
            'slug' => 'luna-arden-'.str()->slug($title),
        ]);
        $album = Album::create([
            'artist_id' => $artist->id,
            'title' => $title.' Album',
            'slug' => str()->slug($title.'-album'),
            'type' => 'album',
            'release_year' => 2026,
        ]);

        return Song::create([
            'artist_id' => $artist->id,
            'album_id' => $album->id,
            'title' => $title,
            'slug' => str()->slug($title),
            'duration' => 180,
            'plays' => 0,
            'track_number' => 1,
        ]);
    }

    public function test_authenticated_user_can_like_and_unlike_a_song(): void
    {
        $user = User::factory()->create();
        $song = $this->song('Backend Song');

        $this->actingAs($user)
            ->postJson(route('api.songs.like', $song), ['liked' => true])
            ->assertOk()
            ->assertJson(['is_liked' => true, 'liked_count' => 1]);

        $this->actingAs($user)
            ->postJson(route('api.songs.like', $song), ['liked' => true])
            ->assertOk()
            ->assertJson(['is_liked' => true, 'liked_count' => 1]);

        $this->assertDatabaseHas('liked_songs', ['user_id' => $user->id, 'song_id' => $song->id]);

        $this->actingAs($user)
            ->postJson(route('api.songs.like', $song), ['liked' => false])
            ->assertOk()
            ->assertJson(['is_liked' => false, 'liked_count' => 0]);

        $this->assertDatabaseMissing('liked_songs', ['user_id' => $user->id, 'song_id' => $song->id]);
    }

    public function test_returns_401_when_a_guest_tries_to_like_a_song(): void
    {
        $song = $this->song('Private Like');

        $this->postJson(route('api.songs.like', $song), ['liked' => true])
            ->assertUnauthorized();

        $this->assertDatabaseMissing('liked_songs', ['song_id' => $song->id]);
    }

    public function test_rejects_a_non_boolean_like_state_without_changing_the_database(): void
    {
        $user = User::factory()->create();
        $song = $this->song('Invalid Like State');

        $this->actingAs($user)
            ->postJson(route('api.songs.like', $song), ['liked' => 'invalid'])
            ->assertUnprocessable();

        $this->assertDatabaseMissing('liked_songs', ['user_id' => $user->id, 'song_id' => $song->id]);
    }

    public function test_liked_songs_page_lists_only_the_authenticated_users_songs(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $likedSong = $this->song('My Liked Song');
        $otherSong = $this->song('Other User Song');
        $user->likedSongs()->attach($likedSong->id);
        $otherUser->likedSongs()->attach($otherSong->id);

        $this->actingAs($user)
            ->get(route('liked-songs'))
            ->assertOk()
            ->assertSee('My Liked Song')
            ->assertDontSee('Other User Song');
    }

    public function test_search_results_include_the_authenticated_users_like_state(): void
    {
        $user = User::factory()->create();
        $likedSong = $this->song('Search Liked');
        $unlikedSong = $this->song('Search Unliked');
        $user->likedSongs()->attach($likedSong->id);

        $this->actingAs($user)
            ->getJson('/api/search?q=Search')
            ->assertOk()
            ->assertJsonPath('data.songs.0.is_liked', true)
            ->assertJsonPath('data.songs.1.is_liked', false);
    }

    public function test_search_results_show_songs_as_unliked_for_a_guest(): void
    {
        $this->song('Guest Search');

        $this->getJson('/api/search?q=Guest')
            ->assertOk()
            ->assertJsonPath('data.songs.0.is_liked', false);
    }
}
