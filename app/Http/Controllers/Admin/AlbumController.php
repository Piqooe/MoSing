<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesCatalog;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Album;
use App\Models\Artist;
use App\Support\Artwork;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AlbumController extends Controller
{
    use ManagesCatalog;

    public const STATUSES = ['published' => 'Published', 'draft' => 'Draft'];

    public const TYPES = ['Album', 'EP', 'Single'];

    public function index(Request $request): View
    {
        $albums = Album::query()
            ->with('artist')
            ->withCount('songs')
            ->when($request->query('q'), fn ($query, string $q) => $query->where('title', 'like', "%{$q}%"))
            ->when($request->query('artist'), fn ($query, string $artist) => $query->whereHas('artist', fn ($a) => $a->where('slug', $artist)))
            ->when($request->query('year'), fn ($query, string $year) => $query->where('release_year', (int) $year))
            ->when(array_key_exists($request->query('status'), self::STATUSES), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('release_year')
            ->orderBy('title')
            ->paginate(10)
            ->withQueryString();

        return view('admin.albums.index', [
            'albums' => $albums,
            'artists' => Artist::orderBy('name')->get(['id', 'name', 'slug']),
            'years' => Album::whereNotNull('release_year')->distinct()->orderByDesc('release_year')->pluck('release_year'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $album = Album::create([
            ...Arr::except($data, ['cover']),
            'slug' => $this->uniqueSlug(Album::class, $data['title']),
            'cover_url' => $this->storeUpload($request->file('cover'), 'albums'),
            'artwork' => ['pattern' => Arr::random(Artwork::PATTERNS), 'palette' => Arr::random(array_keys(Artwork::PALETTES))],
        ]);

        AdminActivity::log('upload', "Added album “{$album->title}”");

        return back()->with('toast', "Album “{$album->title}” added");
    }

    public function update(Request $request, Album $album): RedirectResponse
    {
        $data = $this->validated($request);

        $album->update([
            ...Arr::except($data, ['cover']),
            'slug' => $album->title === $data['title'] ? $album->slug : $this->uniqueSlug(Album::class, $data['title'], $album->id),
            'cover_url' => $this->storeUpload($request->file('cover'), 'albums', $album->cover_url),
        ]);

        AdminActivity::log('update', "Updated album “{$album->title}”");

        return back()->with('toast', "Album “{$album->title}” updated");
    }

    public function destroy(Album $album): RedirectResponse
    {
        $this->deleteUpload($album->cover_url);
        $album->delete();

        AdminActivity::log('delete', "Removed album “{$album->title}”");

        return back()->with('toast', "Album “{$album->title}” deleted");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'artist_id' => ['required', 'exists:artists,id'],
            'type' => ['required', Rule::in(self::TYPES)],
            'release_year' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'description' => ['nullable', 'string', 'max:1000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);
    }
}
