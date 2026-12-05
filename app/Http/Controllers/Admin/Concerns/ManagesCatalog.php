<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait ManagesCatalog
{
    protected function uniqueSlug(string $model, string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: Str::lower(Str::random(8));
        $slug = $base;
        $i = 2;

        while ($model::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    protected function storeUpload(?UploadedFile $file, string $folder, ?string $oldUrl = null): ?string
    {
        if (! $file) {
            return $oldUrl;
        }

        $this->deleteUpload($oldUrl);

        return '/storage/'.$file->store($folder, 'public');
    }

    protected function deleteUpload(?string $url): void
    {
        $path = parse_url((string) $url, PHP_URL_PATH);

        if ($path && str_starts_with($path, '/storage/')) {
            Storage::disk('public')->delete(substr($path, strlen('/storage/')));
        }
    }

    protected function parseDuration(?string $value): int
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{1,3}):([0-5]?\d)/', $value, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }

        return (int) $value;
    }
}
