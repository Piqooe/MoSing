<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ManagesCatalog;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Album;
use App\Models\Artist;
use App\Models\Category;
use App\Models\Song;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SongController extends Controller
{
    use ManagesCatalog;

    public const STATUSES = ['published' => 'Published', 'draft' => 'Draft', 'processing' => 'Processing'];

    public const SORTS = ['plays' => 'Most plays', 'newest' => 'Newest', 'title' => 'Title A–Z'];

    public function index(Request $request): View
    {
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'plays';

        $songs = Song::query()
            ->with(['artist', 'album', 'category'])
            ->when($request->query('q'), function ($query, string $q) {
                $query->where(fn ($inner) => $inner
                    ->where('title', 'like', "%{$q}%")
                    ->orWhereHas('artist', fn ($artist) => $artist->where('name', 'like', "%{$q}%")));
            })
            ->when($request->query('genre'), fn ($query, string $genre) => $query->whereHas('category', fn ($c) => $c->where('slug', $genre)))
            ->when(array_key_exists($request->query('status'), self::STATUSES), fn ($query) => $query->where('status', $request->query('status')))
            ->when($sort === 'plays', fn ($query) => $query->orderByDesc('plays'))
            ->when($sort === 'newest', fn ($query) => $query->latest())
            ->when($sort === 'title', fn ($query) => $query->orderBy('title'))
            ->orderBy('id')
            ->paginate(9)
            ->withQueryString();

        return view('admin.songs.index', [
            'songs' => $songs,
            'sort' => $sort,
            'genres' => Category::orderBy('name')->get(),
            'artists' => Artist::orderBy('name')->get(['id', 'name']),
            'albums' => Album::orderBy('title')->get(['id', 'title', 'artist_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $song = Song::create([
            ...Arr::except($data, ['audio', 'cover', 'publish']),
            'slug' => $this->uniqueSlug(Song::class, $data['title']),
            'duration' => $this->parseDuration($request->input('duration')),
            'status' => $request->boolean('publish') ? 'published' : 'draft',
            'audio_url' => $this->storeUpload($request->file('audio'), 'songs/audio'),
            'cover_url' => $this->storeUpload($request->file('cover'), 'songs/covers'),
        ]);

        AdminActivity::log('upload', "Added song “{$song->title}”");

        return back()->with('toast', "Song “{$song->title}” added");
    }

    public function update(Request $request, Song $song): RedirectResponse
    {
        $data = $this->validated($request, $song);

        $song->update([
            ...Arr::except($data, ['audio', 'cover', 'publish', 'status']),
            'slug' => $song->title === $data['title'] ? $song->slug : $this->uniqueSlug(Song::class, $data['title'], $song->id),
            'duration' => $this->parseDuration($request->input('duration')) ?: $song->duration,
            'status' => $data['status'] ?? match (true) {
                $request->boolean('publish') => 'published',
                $song->status === 'published' => 'draft',
                default => $song->status,
            },
            'audio_url' => $this->storeUpload($request->file('audio'), 'songs/audio', $song->audio_url),
            'cover_url' => $this->storeUpload($request->file('cover'), 'songs/covers', $song->getRawOriginal('cover_url')),
        ]);

        AdminActivity::log('update', "Updated song “{$song->title}”");

        return back()->with('toast', "Song “{$song->title}” updated");
    }

    public function destroy(Song $song): RedirectResponse
    {
        $this->deleteSongs(collect([$song]));

        return back()->with('toast', "Song “{$song->title}” deleted");
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:songs,id'],
            'action' => ['required', Rule::in(['delete', 'status'])],
            'status' => ['required_if:action,status', 'nullable', Rule::in(array_keys(self::STATUSES))],
        ]);

        $songs = Song::whereKey($data['ids'])->get();
        $count = $songs->count();
        $noun = $count === 1 ? 'song' : 'songs';

        if ($data['action'] === 'delete') {
            $this->deleteSongs($songs);

            return back()->with('toast', "{$count} {$noun} deleted");
        }

        Song::whereKey($data['ids'])->update(['status' => $data['status']]);
        AdminActivity::log('update', "Changed {$count} {$noun} to ".self::STATUSES[$data['status']]);

        return back()->with('toast', "{$count} {$noun} set to ".self::STATUSES[$data['status']]);
    }

    private function deleteSongs($songs): void
    {
        foreach ($songs as $song) {
            $this->deleteUpload($song->audio_url);
            $this->deleteUpload($song->getRawOriginal('cover_url'));
            $song->delete();
        }

        $titles = $songs->pluck('title');
        AdminActivity::log('delete', $titles->count() === 1
            ? "Deleted song “{$titles->first()}”"
            : "Deleted {$titles->count()} songs");
    }

    private function validated(Request $request, ?Song $song = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'artist_id' => ['required', 'exists:artists,id'],
            'album_id' => ['nullable', 'exists:albums,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'track_number' => ['nullable', 'integer', 'min:1', 'max:999'],
            'release_date' => ['nullable', 'date'],
            'duration' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'publish' => ['nullable', 'boolean'],
            'audio' => [$song ? 'nullable' : 'required', 'file', 'extensions:mp3,wav,flac', 'max:51200'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'dimensions:min_width=640,min_height=640', 'max:5120'],
        ], [
            'audio.required' => 'Pilih file audio dulu.',
            'cover.dimensions' => 'Cover minimal 640×640 piksel.',
        ]);

        if (! empty($data['album_id']) && Album::whereKey($data['album_id'])->value('artist_id') != $data['artist_id']) {
            throw ValidationException::withMessages(['album_id' => 'Album ini bukan milik artis yang dipilih.']);
        }

        unset($data['duration']);

        return $data;
    }
}
