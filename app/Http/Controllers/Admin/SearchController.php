<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\Song;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        return view('admin.search', [
            'q' => $q,
            'songs' => $q === '' ? collect() : Song::with('artist')->where('title', 'like', "%{$q}%")->orderByDesc('plays')->take(6)->get(),
            'artists' => $q === '' ? collect() : Artist::where('name', 'like', "%{$q}%")->orderBy('name')->take(6)->get(),
            'users' => $q === '' ? collect() : User::where(fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))->orderBy('name')->take(6)->get(),
        ]);
    }
}
