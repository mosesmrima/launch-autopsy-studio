<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WatchlistItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'alert_config' => 'array',
        ];
    }

    public function token(): BelongsTo
    {
        return $this->belongsTo(Token::class);
    }
}
