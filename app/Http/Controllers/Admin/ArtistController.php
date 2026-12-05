<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesCatalog;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use App\Support\Artwork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ArtistController extends Controller
{
    use ManagesCatalog;

    public function index(Request $request): View
    {
        $artists = Artist::query()
            ->withCount(['albums', 'songs'])
            ->when($request->query('q'), fn ($query, string $q) => $query->where('name', 'like', "%{$q}%"))
            ->when($request->query('genre'), fn ($query, string $genre) => $query->whereHas('songs.category', fn ($c) => $c->where('slug', $genre)))
            ->when($request->query('verification') === 'verified', fn ($query) => $query->where('is_verified', true))
            ->when($request->query('verification') === 'pending', fn ($query) => $query->where('is_verified', false))
            ->orderByDesc('monthly_listeners')
            ->orderBy('name')
            ->paginate(8)
            ->withQueryString();

        return view('admin.artists.index', [
            'artists' => $artists,
            'mainGenres' => $this->mainGenres($artists->pluck('id')->all()),
            'genres' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $artist = Artist::create([
            ...Arr::except($data, ['photo']),
            'slug' => $this->uniqueSlug(Artist::class, $data['name']),
            'is_verified' => $request->boolean('is_verified'),
            'photo_url' => $this->storeUpload($request->file('photo'), 'artists'),
            'artwork' => ['palette' => Arr::random(array_keys(Artwork::PALETTES))],
        ]);

        AdminActivity::log('upload', "Added artist “{$artist->name}”");

        return back()->with('toast', "Artist “{$artist->name}” added");
    }

    public function update(Request $request, Artist $artist): RedirectResponse
    {
        $data = $this->validated($request);

        $artist->update([
            ...Arr::except($data, ['photo']),
            'slug' => $artist->name === $data['name'] ? $artist->slug : $this->uniqueSlug(Artist::class, $data['name'], $artist->id),
            'is_verified' => $request->boolean('is_verified'),
            'photo_url' => $this->storeUpload($request->file('photo'), 'artists', $artist->photo_url),
        ]);

        AdminActivity::log('update', "Updated artist “{$artist->name}”");

        return back()->with('toast', "Artist “{$artist->name}” updated");
    }

    public function destroy(Artist $artist): RedirectResponse
    {
        $this->deleteUpload($artist->photo_url);
        $artist->delete();

        AdminActivity::log('delete', "Removed artist “{$artist->name}”");

        return back()->with('toast', "Artist “{$artist->name}” deleted");
    }

    private function mainGenres(array $artistIds): array
    {
        $rows = Song::query()
            ->whereIn('artist_id', $artistIds)
            ->whereNotNull('category_id')
            ->select('artist_id', 'category_id', DB::raw('count(*) as total'))
            ->groupBy('artist_id', 'category_id')
            ->get()
            ->sortByDesc('total')
            ->unique('artist_id');

        $categories = Category::whereKey($rows->pluck('category_id'))->get()->keyBy('id');

        return $rows->mapWithKeys(fn ($row) => [$row->artist_id => $categories[$row->category_id]])->all();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'monthly_listeners' => ['nullable', 'integer', 'min:0'],
            'is_verified' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]) + ['monthly_listeners' => 0];
    }
}
