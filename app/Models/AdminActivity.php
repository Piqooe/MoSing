<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AdminActivity extends Model
{
    protected $fillable = ['user_id', 'type', 'message'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function log(string $type, string $message): self
    {
        return static::create([
            'user_id' => Auth::id(),
            'type' => $type,
            'message' => $message,
        ]);
    }
}
