<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'color'];

    public function songs(): HasMany
    {
        return $this->hasMany(Song::class);
    }

    public function accent(): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', (string) $this->color) ? $this->color : '#00BFFF';
    }
}
