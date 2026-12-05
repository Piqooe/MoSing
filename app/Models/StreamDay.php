<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StreamDay extends Model
{
    protected $fillable = ['date', 'streams'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'streams' => 'integer',
        ];
    }
}
