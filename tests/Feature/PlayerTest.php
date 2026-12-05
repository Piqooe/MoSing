<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerTest extends TestCase
{
    use RefreshDatabase;

    private Artist $artist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artist = Artist::create(['name' => 'The 1975', 'slug' => 'the-1975']);
    }

    private function song(string $title, array $attributes = []): Song
    {
        return Song::create([
            'artist_id' => $this->artist->id,
            'title' => $title,
            'slug' => str($title)->slug(),
            'duration' => 325,
            'audio_url' => '/storage/songs/audio/'.str($title)->slug().'.mp3',
            ...$attributes,
        ]);
    }

    public function test_queue_keeps_requested_order_and_skips_songs_without_audio(): void
    {
        $about = $this->song('About You');
        $robbers = $this->song('Robbers');
        $silent = $this->song('Silent Demo', ['audio_url' => null]);

        $this->getJson(route('api.player.queue', ['songs' => "{$robbers->id},{$silent->id},{$about->id}"]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Robbers')
            ->assertJsonPath('data.1.title', 'About You')
            ->assertJsonPath('data.1.audio_url', '/storage/songs/audio/about-you.mp3')
            ->assertJsonPath('data.1.artist', 'The 1975')
            ->assertJsonPath('data.1.album_url', null);
    }

    public function test_queue_can_be_built_from_an_album_artist_or_liked_songs(): void
    {
        $album = Album::create(['artist_id' => $this->artist->id, 'title' => 'Being Funny', 'slug' => 'being-funny']);
        $second = $this->song('Part of the Band', ['album_id' => $album->id, 'track_number' => 2]);
        $this->song('The 1975', ['album_id' => $album->id, 'track_number' => 1]);
        $user = User::factory()->create();
        $user->likedSongs()->attach($second);

        $this->getJson(route('api.player.queue', ['album' => $album->id]))
            ->assertJsonPath('data.0.title', 'The 1975')
            ->assertJsonPath('data.1.title', 'Part of the Band');

        $this->getJson(route('api.player.queue', ['artist' => $this->artist->id]))->assertJsonCount(2, 'data');

        $this->actingAs($user)
            ->getJson(route('api.player.queue', ['liked' => 1]))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_liked', true);
    }

    public function test_player_bar_renders_for_a_song_without_an_album(): void
    {
        $song = $this->song('About You');

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('data-initial-song="'.$song->id.'"', false)
            ->assertSee('data-player-toggle', false);
    }
}
