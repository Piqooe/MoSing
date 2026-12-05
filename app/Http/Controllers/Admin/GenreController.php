<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesCatalog;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GenreController extends Controller
{
    use ManagesCatalog;

    public const SORTS = ['songs' => 'Most songs', 'albums' => 'Most albums', 'name' => 'Name A–Z'];

    public function index(Request $request): View
    {
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'songs';

        $genres = Category::query()
            ->withCount([
                'songs',
                'songs as albums_count' => fn ($query) => $query->select(DB::raw('count(distinct album_id)')),
            ])
            ->when($request->query('q'), fn ($query, string $q) => $query->where('name', 'like', "%{$q}%"))
            ->when($sort === 'songs', fn ($query) => $query->orderByDesc('songs_count'))
            ->when($sort === 'albums', fn ($query) => $query->orderByDesc('albums_count'))
            ->orderBy('name')
            ->get();

        return view('admin.genres.index', ['genres' => $genres, 'sort' => $sort]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $genre = Category::create([...$data, 'slug' => $this->uniqueSlug(Category::class, $data['name'])]);

        AdminActivity::log('upload', "Added genre “{$genre->name}”");

        return back()->with('toast', "Genre “{$genre->name}” added");
    }

    public function update(Request $request, Category $genre): RedirectResponse
    {
        $data = $this->validated($request, $genre);

        $genre->update([
            ...$data,
            'slug' => $genre->name === $data['name'] ? $genre->slug : $this->uniqueSlug(Category::class, $data['name'], $genre->id),
        ]);

        AdminActivity::log('update', "Updated genre “{$genre->name}”");

        return back()->with('toast', "Genre “{$genre->name}” updated");
    }

    public function destroy(Category $genre): RedirectResponse
    {
        $genre->delete();

        AdminActivity::log('delete', "Removed genre “{$genre->name}”");

        return back()->with('toast', "Genre “{$genre->name}” deleted");
    }

    private function validated(Request $request, ?Category $genre = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:categories,name'.($genre ? ",{$genre->id}" : '')],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
    }
}
