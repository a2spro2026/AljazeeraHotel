<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestauOrder extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_read' => 'boolean',
        'archived' => 'boolean',
        'optin' => 'boolean',
        'items' => 'array',
        'total' => 'float',
        'ordered_at' => 'datetime',
    ];
}
