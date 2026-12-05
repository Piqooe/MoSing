<?php

namespace Tests\Feature;

use App\Models\Album;
use App\Models\Artist;
use App\Models\Song;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_starts_with_a_loading_skeleton(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-home-loading', false)
            ->assertSee('data-home-content', false)
            ->assertSee(route('home.content'), false);
    }

    public function test_home_content_endpoint_returns_the_home_sections(): void
    {
        $artist = Artist::create(['name' => 'Luna Arden', 'slug' => 'luna-arden']);
        $album = Album::create([
            'artist_id' => $artist->id,
            'title' => 'Loading Test Album',
            'slug' => 'loading-test-album',
            'type' => 'album',
            'release_year' => 2026,
        ]);
        Song::create([
            'artist_id' => $artist->id,
            'album_id' => $album->id,
            'title' => 'Loading Test Song',
            'slug' => 'loading-test-song',
            'duration' => 222,
            'plays' => 100,
            'track_number' => 1,
        ]);

        $this->get(route('home.content'))
            ->assertOk()
            ->assertSee('Popular Songs')
            ->assertSee('Loading Test Album')
            ->assertSee('Loading Test Song');
    }

    public function test_home_content_endpoint_renders_when_there_are_no_songs(): void
    {
        $this->get(route('home.content'))
            ->assertOk()
            ->assertSee('Popular Songs')
            ->assertSee('No releases yet');
    }
}
