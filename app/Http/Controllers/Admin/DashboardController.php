<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Models\StreamDay;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public const RANGES = ['7d' => '7D', '30d' => '30D', '12m' => '12M'];

    public function index(Request $request): View
    {
        $range = array_key_exists($request->query('range'), self::RANGES) ? $request->query('range') : '12m';

        $stats = [
            ['label' => 'Total Songs', 'icon' => 'music', 'model' => Song::class],
            ['label' => 'Total Albums', 'icon' => 'disc-3', 'model' => Album::class],
            ['label' => 'Total Artists', 'icon' => 'mic-vocal', 'model' => Artist::class],
            ['label' => 'Total Users', 'icon' => 'users', 'model' => User::class],
        ];

        foreach ($stats as &$stat) {
            $stat['value'] = $stat['model']::count();
            $stat['growth'] = $this->monthlyGrowth($stat['model']);
        }
        unset($stat);

        return view('admin.dashboard', [
            'stats' => $stats,
            'range' => $range,
            'streams' => $this->streams($range),
            'topGenres' => $this->topGenres(),
            'recentSongs' => Song::with(['artist', 'album', 'category'])->latest()->latest('id')->take(5)->get(),
            'activities' => AdminActivity::latest()->latest('id')->take(4)->get(),
        ]);
    }

    private function monthlyGrowth(string $model): float
    {
        $startOfMonth = now()->startOfMonth();
        $before = $model::where('created_at', '<', $startOfMonth)->count();
        $added = $model::where('created_at', '>=', $startOfMonth)->count();

        return $before > 0 ? round($added / $before * 100, 1) : ($added > 0 ? 100.0 : 0.0);
    }

    private function streams(string $range): array
    {
        $today = now()->startOfDay();

        [$buckets, $previousStart, $periodLabel] = match ($range) {
            '7d' => [$this->dayBuckets($today, 7, 'D'), $today->copy()->subDays(13), 'this week'],
            '30d' => [$this->dayBuckets($today, 30, 'j'), $today->copy()->subDays(59), 'this month'],
            default => [$this->monthBuckets($today), $today->copy()->startOfMonth()->subMonths(23), 'this year'],
        };

        $start = $buckets->first()['start'];
        $days = StreamDay::where('date', '>=', $previousStart->toDateString())->get(['date', 'streams']);

        $bars = $buckets->map(function (array $bucket) use ($days) {
            $value = (int) $days
                ->filter(fn (StreamDay $day) => $day->date->betweenIncluded($bucket['start'], $bucket['end']))
                ->sum('streams');

            return ['label' => $bucket['label'], 'tooltip' => $bucket['tooltip'], 'value' => $value];
        });

        $total = (int) $bars->sum('value');
        $previous = (int) $days->filter(fn (StreamDay $day) => $day->date->lt($start))->sum('streams');

        return [
            'bars' => $bars,
            'total' => $total,
            'growth' => $previous > 0 ? round(($total - $previous) / $previous * 100, 1) : 0.0,
            'max' => $this->niceMax((int) $bars->max('value')),
            'periodLabel' => $periodLabel,
        ];
    }

    private function dayBuckets(Carbon $today, int $count, string $labelFormat): Collection
    {
        return collect(range($count - 1, 0))->map(function (int $ago) use ($today, $labelFormat) {
            $day = $today->copy()->subDays($ago);

            return ['start' => $day, 'end' => $day->copy()->endOfDay(), 'label' => $day->format($labelFormat), 'tooltip' => $day->format('M j, Y')];
        });
    }

    private function monthBuckets(Carbon $today): Collection
    {
        return collect(range(11, 0))->map(function (int $ago) use ($today) {
            $month = $today->copy()->startOfMonth()->subMonths($ago);

            return ['start' => $month, 'end' => $month->copy()->endOfMonth(), 'label' => $month->format('M'), 'tooltip' => $month->format('M Y')];
        });
    }

    private function niceMax(int $value): int
    {
        if ($value <= 0) {
            return 100;
        }

        $magnitude = 10 ** (strlen((string) $value) - 1);

        foreach ([1, 2, 2.5, 4, 5, 10] as $step) {
            if ($value <= $step * $magnitude) {
                return (int) ($step * $magnitude);
            }
        }

        return 10 * $magnitude;
    }

    private function topGenres(): Collection
    {
        $genres = Category::query()
            ->withSum('songs', 'plays')
            ->get()
            ->filter(fn (Category $genre) => $genre->songs_sum_plays > 0)
            ->sortByDesc('songs_sum_plays')
            ->take(6);

        $total = (int) Song::whereNotNull('category_id')->sum('plays');

        return $genres->map(fn (Category $genre) => [
            'name' => $genre->name,
            'color' => $genre->accent(),
            'percent' => $total > 0 ? round($genre->songs_sum_plays / $total * 100) : 0,
        ])->values();
    }
}
