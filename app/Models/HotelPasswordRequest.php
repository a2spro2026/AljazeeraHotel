<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelPasswordRequest extends Model
{
    protected $fillable = [
        'hotel_user_id', 'email', 'status', 'sent_by', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(HotelUser::class, 'hotel_user_id');
    }
}
