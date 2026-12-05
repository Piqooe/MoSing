<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\StreamDay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Artist $artist;

    private Album $album;

    private Category $pop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['name' => 'Rizky Saputra', 'role' => 'admin']);
        $this->artist = Artist::create(['name' => 'Luna Arden', 'slug' => 'luna-arden', 'is_verified' => true, 'monthly_listeners' => 4218903]);
        $this->album = Album::create(['artist_id' => $this->artist->id, 'title' => 'Midnight Echoes', 'slug' => 'midnight-echoes', 'release_year' => 2026]);
        $this->pop = Category::create(['name' => 'Pop', 'slug' => 'pop', 'color' => '#E11D48']);
    }

    private function song(array $attributes = []): Song
    {
        return Song::create([
            'artist_id' => $this->artist->id,
            'album_id' => $this->album->id,
            'category_id' => $this->pop->id,
            'title' => 'Starlight Avenue',
            'slug' => 'starlight-avenue-'.Song::count(),
            'duration' => 222,
            'plays' => 48201733,
            ...$attributes,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_non_admin_users_are_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_logs_in_to_the_dashboard(): void
    {
        $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_dashboard_shows_stats_chart_genres_uploads_and_activity(): void
    {
        $this->song(['title' => 'Electric Bloom', 'status' => 'processing']);
        StreamDay::create(['date' => now()->toDateString(), 'streams' => 24800000]);
        AdminActivity::create(['type' => 'upload', 'message' => 'NOVA uploaded 12 tracks']);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total Songs')
            ->assertSee('Streams overview')
            ->assertSee('24.8M streams')
            ->assertSee('Top genres')
            ->assertSee('Pop')
            ->assertSee('Electric Bloom')
            ->assertSee('Processing')
            ->assertSee('NOVA uploaded 12 tracks');

        foreach (['7d', '30d'] as $range) {
            $this->actingAs($this->admin)->get(route('admin.dashboard', ['range' => $range]))->assertOk();
        }
    }

    public function test_songs_can_be_filtered(): void
    {
        $this->song(['title' => 'Hold On to Summer']);
        $this->song(['title' => 'Kota Tanpa Tidur', 'status' => 'draft']);

        $this->actingAs($this->admin)
            ->get(route('admin.songs.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Kota Tanpa Tidur')
            ->assertDontSee('Hold On to Summer');
    }

    public function test_admin_can_upload_a_song(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)
            ->post(route('admin.songs.store'), [
                'title' => 'Neon Rain',
                'artist_id' => $this->artist->id,
                'album_id' => $this->album->id,
                'category_id' => $this->pop->id,
                'track_number' => 2,
                'release_date' => '2026-03-14',
                'duration' => '4:05',
                'publish' => '1',
                'audio' => UploadedFile::fake()->create('neon-rain.mp3', 2048, 'audio/mpeg'),
                'cover' => UploadedFile::fake()->image('cover.jpg', 640, 640),
            ])
            ->assertRedirect()
            ->assertSessionHas('toast', 'Song “Neon Rain” added');

        $song = Song::where('title', 'Neon Rain')->firstOrFail();
        $this->assertSame(245, $song->duration);
        $this->assertSame('published', $song->status);
        $this->assertSame('neon-rain', $song->slug);
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $song->audio_url));
        $this->assertDatabaseHas('admin_activities', ['message' => 'Added song “Neon Rain”']);
    }

    public function test_oversized_upload_returns_back_with_a_message(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.songs.index'))
            ->call('POST', route('admin.songs.store'), server: ['CONTENT_LENGTH' => PHP_INT_MAX])
            ->assertRedirect(route('admin.songs.index'))
            ->assertSessionHas('toast', fn (string $toast) => str_starts_with($toast, 'File terlalu besar.'));
    }

    public function test_song_upload_requires_audio_and_matching_album(): void
    {
        $other = Artist::create(['name' => 'NOVA', 'slug' => 'nova']);

        $this->actingAs($this->admin)
            ->post(route('admin.songs.store'), [
                'title' => 'Neon Rain',
                'artist_id' => $other->id,
                'album_id' => $this->album->id,
                '_modal' => 'song-modal',
            ])
            ->assertSessionHasErrors('audio');

        $this->actingAs($this->admin)
            ->post(route('admin.songs.store'), [
                'title' => 'Neon Rain',
                'artist_id' => $other->id,
                'album_id' => $this->album->id,
                'audio' => UploadedFile::fake()->create('a.mp3', 10, 'audio/mpeg'),
            ])
            ->assertSessionHasErrors('album_id');
    }

    public function test_admin_can_update_bulk_change_and_delete_songs(): void
    {
        $a = $this->song(['title' => 'Hold On to Summer']);
        $b = $this->song(['title' => 'Neon Rain']);
        $c = $this->song(['title' => 'Paper Hearts']);

        $this->actingAs($this->admin)
            ->put(route('admin.songs.update', $c), [
                'title' => 'Paper Hearts',
                'artist_id' => $this->artist->id,
                'duration' => '2:59',
                'publish' => '0',
            ])
            ->assertSessionHas('toast', 'Song “Paper Hearts” updated');
        $this->assertSame('draft', $c->fresh()->status);
        $this->assertSame(179, $c->fresh()->duration);

        $processing = $this->song(['title' => 'Blue Tide', 'status' => 'processing']);
        $this->put(route('admin.songs.update', $processing), ['title' => 'Blue Tide', 'artist_id' => $this->artist->id, 'publish' => '0']);
        $this->assertSame('processing', $processing->fresh()->status);

        $this->post(route('admin.songs.bulk'), ['ids' => [$a->id, $b->id], 'action' => 'status', 'status' => 'processing'])
            ->assertSessionHas('toast', '2 songs set to Processing');
        $this->assertSame('processing', $a->fresh()->status);

        $this->post(route('admin.songs.bulk'), ['ids' => [$a->id, $b->id], 'action' => 'delete'])
            ->assertSessionHas('toast', '2 songs deleted');
        $this->assertModelMissing($a);
        $this->assertModelMissing($b);

        $this->delete(route('admin.songs.destroy', $c))->assertSessionHas('toast');
        $this->assertModelMissing($c);
    }

    public function test_album_crud(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.albums.store'), [
                'title' => 'Neon Horizon', 'artist_id' => $this->artist->id, 'type' => 'Album', 'release_year' => 2025, 'status' => 'published',
            ])
            ->assertSessionHas('toast', 'Album “Neon Horizon” added');

        $album = Album::where('slug', 'neon-horizon')->firstOrFail();

        $this->get(route('admin.albums.index'))->assertOk()->assertSee('Neon Horizon')->assertSee('Midnight Echoes');

        $this->put(route('admin.albums.update', $album), [
            'title' => 'Neon Horizon (Deluxe)', 'artist_id' => $this->artist->id, 'type' => 'EP', 'release_year' => 2025, 'status' => 'draft',
        ]);
        $this->assertSame('neon-horizon-deluxe', $album->fresh()->slug);
        $this->assertSame('draft', $album->fresh()->status);

        $this->delete(route('admin.albums.destroy', $album));
        $this->assertModelMissing($album);
    }

    public function test_artist_crud_and_main_genre(): void
    {
        $this->song();

        $this->actingAs($this->admin)
            ->get(route('admin.artists.index', ['verification' => 'verified']))
            ->assertOk()
            ->assertSee('Luna Arden')
            ->assertSee('4,218,903')
            ->assertSee('Pop');

        $this->post(route('admin.artists.store'), ['name' => 'Nadia Rae', 'monthly_listeners' => 988410])
            ->assertSessionHas('toast', 'Artist “Nadia Rae” added');

        $nadia = Artist::where('slug', 'nadia-rae')->firstOrFail();
        $this->assertFalse($nadia->is_verified);

        $this->put(route('admin.artists.update', $nadia), ['name' => 'Nadia Rae', 'monthly_listeners' => 1000000, 'is_verified' => '1']);
        $this->assertTrue($nadia->fresh()->is_verified);

        $this->delete(route('admin.artists.destroy', $nadia));
        $this->assertModelMissing($nadia);
    }

    public function test_genre_crud_keeps_songs_when_deleted(): void
    {
        $song = $this->song();

        $this->actingAs($this->admin)
            ->get(route('admin.genres.index'))
            ->assertOk()
            ->assertSee('1 song · 1 album', false);

        $this->post(route('admin.genres.store'), ['name' => 'City Pop', 'color' => '#ff8800'])
            ->assertSessionHas('toast', 'Genre “City Pop” added');
        $this->post(route('admin.genres.store'), ['name' => 'Pop', 'color' => '#ff8800'])
            ->assertSessionHasErrors('name');

        $this->put(route('admin.genres.update', $this->pop), ['name' => 'Pop', 'color' => '#112233']);
        $this->assertSame('#112233', $this->pop->fresh()->color);

        $this->delete(route('admin.genres.destroy', $this->pop));
        $this->assertModelMissing($this->pop);
        $this->assertNull($song->fresh()->category_id);
    }

    public function test_user_management(): void
    {
        $user = User::factory()->create(['name' => 'Dimas Arya', 'plan' => 'free']);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Active users')
            ->assertSee('Dimas Arya');

        $this->post(route('admin.users.store'), [
            'name' => 'Eka Wulandari', 'email' => 'eka.w@mail.com', 'password' => 'rahasia123', 'role' => 'user', 'plan' => 'family',
        ])->assertSessionHas('toast', 'User “Eka Wulandari” added');
        $this->assertDatabaseHas('users', ['email' => 'eka.w@mail.com', 'plan' => 'family']);

        $this->patch(route('admin.users.suspend', $user));
        $this->assertSame('suspended', $user->fresh()->status);

        $this->put(route('admin.users.update', $user), [
            'name' => 'Dimas Arya', 'email' => $user->email, 'role' => 'artist', 'plan' => 'premium', 'status' => 'active',
        ]);
        $this->assertSame('premium', $user->fresh()->plan);

        $this->delete(route('admin.users.destroy', $user));
        $this->assertModelMissing($user);
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin)->patch(route('admin.users.suspend', $this->admin))->assertStatus(422);
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertStatus(422);

        $this->actingAs($this->admin)
            ->put(route('admin.users.update', $this->admin), [
                'name' => 'Rizky', 'email' => $this->admin->email, 'role' => 'user', 'plan' => 'free', 'status' => 'active',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_song_without_album_renders_in_the_app(): void
    {
        $this->song(['title' => 'Lonely Single', 'album_id' => null]);

        $this->actingAs($this->admin)
            ->get(route('home.content'))
            ->assertOk()
            ->assertSee('Lonely Single');
    }

    public function test_global_search(): void
    {
        $this->song();

        $this->actingAs($this->admin)
            ->get(route('admin.search', ['q' => 'Luna']))
            ->assertOk()
            ->assertSee('Luna Arden');
    }
}
