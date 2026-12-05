<?php

namespace Database\Seeders;

use App\Models\AdminActivity;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\StreamDay;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        $admin = User::updateOrCreate(
            ['email' => 'admin@mosing.app'],
            ['name' => 'Rizky Saputra', 'password' => Hash::make('password'), 'role' => 'admin', 'plan' => 'premium', 'status' => 'active'],
        );

        User::where('email', 'alya@mosing.app')->update(['plan' => 'premium']);

        $users = [
            ['Bima Pratama', 'bima.p@mail.com', 'free', 'user', 'active', '2025-03-03', 2 * 60],
            ['Citra Lestari', 'citra.l@mail.com', 'premium', 'artist', 'active', '2024-07-19', 26 * 60],
            ['Dimas Arya', 'dimas.arya@mail.com', 'free', 'user', 'suspended', '2026-10-02', 5 * 24 * 60],
            ['Eka Wulandari', 'eka.w@mail.com', 'family', 'user', 'active', '2026-02-27', 60],
            ['Fajar Nugroho', 'fajar.n@mail.com', 'premium', 'admin', 'active', '2023-08-08', 1],
            ['Gita Maharani', 'gita.m@mail.com', 'free', 'user', 'active', now()->subDays(3)->toDateString(), 6],
            ['Hendra Wijaya', 'hendra.w@mail.com', 'student', 'user', 'inactive', '2025-09-14', 21 * 24 * 60],
        ];

        foreach ($users as [$name, $email, $plan, $role, $status, $joined, $minutesAgo]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password'), 'plan' => $plan, 'role' => $role, 'status' => $status],
            );
            $user->forceFill(['created_at' => $joined, 'last_active_at' => now()->subMinutes($minutesAgo)])->saveQuietly();
        }

        $artists = [
            'luna-arden' => [true, 4218903], 'sora-malik' => [true, 2904551], 'nova' => [true, 2511087],
            'elio-hart' => [true, 1322960], 'nadia-rae' => [false, 988410], 'aruna' => [true, 870224],
            'hikari-sun' => [false, 640198], 'mara-quinn' => [true, 512773],
        ];

        foreach ($artists as $slug => [$verified, $listeners]) {
            Artist::where('slug', $slug)->update(['is_verified' => $verified, 'monthly_listeners' => $listeners]);
        }

        Album::whereIn('slug', ['midnight-echoes', 'senja-di-kota'])->update(['status' => 'draft']);

        $genre = fn (string $slug) => Category::where('slug', $slug)->value('id');
        $album = fn (?string $slug) => $slug ? Album::where('slug', $slug)->first() : null;

        $songs = [
            ['Starlight Avenue', 'midnight-echoes', null, 'pop', 222, 48201733, 'published', 24 * 40],
            ['Hold On to Summer', 'golden-hour-drive', null, 'pop', 198, 36912045, 'published', 24 * 35],
            ['Neon Rain', 'neon-horizon', null, 'indie', 245, 29550118, 'published', 24 * 30],
            ['Kota Tanpa Tidur', 'senja-di-kota', null, 'indie', 231, 22104987, 'draft', 24 * 28],
            ['Paper Hearts', 'paper-planets', null, 'acoustic', 179, 18744302, 'published', 24 * 25],
            ['Blue Tide', 'ocean-letters', null, 'acoustic', 216, 15230876, 'processing', 26],
            ['Electric Bloom', 'electric-bloom', null, 'electronic', 192, 12980441, 'published', 2],
            ['Thunder in May', 'quiet-storms', null, 'rock', 261, 9871205, 'published', 24 * 20],
            ['Shibuya Lights', 'lost-in-tokyo', null, 'lo-fi', 207, 8402166, 'published', 24 * 27],
            ['Silver Lining', null, 'luna-arden', 'pop', 201, 6120554, 'published', 5],
            ['Hujan Bulan Juni', 'after-rain', null, 'indie', 238, 0, 'draft', 30],
        ];

        foreach ($songs as $i => [$title, $albumSlug, $artistSlug, $genreSlug, $duration, $plays, $status, $hoursAgo]) {
            $songAlbum = $album($albumSlug);
            $artistId = $songAlbum?->artist_id ?? Artist::where('slug', $artistSlug)->value('id');

            if (! $artistId) {
                continue;
            }

            $song = Song::updateOrCreate(
                ['slug' => str($title)->slug()->toString()],
                [
                    'title' => $title,
                    'artist_id' => $artistId,
                    'album_id' => $songAlbum?->id,
                    'category_id' => $genre($genreSlug),
                    'duration' => $duration,
                    'plays' => $plays,
                    'status' => $status,
                    'track_number' => 1,
                    'release_date' => now()->subHours($hoursAgo)->toDateString(),
                ],
            );
            $song->forceFill(['created_at' => now()->subHours($hoursAgo)])->saveQuietly();
        }

        $this->seedStreams();

        if (AdminActivity::count() === 0) {
            $activities = [
                ['delete', 'Admin removed album “Old Demos”', 26 * 60],
                ['warning', '“Blue Tide” audio is still processing', 6 * 60],
                ['user', '1,204 new users signed up today', 4 * 60],
                ['upload', 'NOVA uploaded 12 tracks to “Electric Bloom”', 2 * 60],
            ];

            foreach ($activities as [$type, $message, $minutesAgo]) {
                AdminActivity::create(['user_id' => $admin->id, 'type' => $type, 'message' => $message])
                    ->forceFill(['created_at' => now()->subMinutes($minutesAgo)])->saveQuietly();
            }
        }
    }

    private function seedStreams(): void
    {
        mt_srand(2026);
        $rows = [];

        for ($ago = 729; $ago >= 0; $ago--) {
            $date = now()->subDays($ago);
            $trend = 1 + (729 - $ago) / 729 * 1.6;
            $weekend = $date->isWeekend() ? 1.18 : 1;
            $noise = mt_rand(88, 112) / 100;

            $rows[] = [
                'date' => $date->toDateString(),
                'streams' => (int) (310000 * $trend * $weekend * $noise),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        StreamDay::upsert($rows, ['date'], ['streams', 'updated_at']);
    }
}
