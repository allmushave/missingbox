<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code',
    'purpose',
    'device_uid',
    'user_id',
    'used_at',
])]
class IssuedCode extends Model
{
    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }
}
