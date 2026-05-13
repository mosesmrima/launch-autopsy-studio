<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Token extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'first_seen_at' => 'datetime',
            'latest_listing_time' => 'datetime',
        ];
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(TokenSnapshot::class);
    }

    public function latestSnapshot(): HasOne
    {
        return $this->hasOne(TokenSnapshot::class)->latestOfMany('captured_at');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(TokenScore::class);
    }

    public function latestScore(): HasOne
    {
        return $this->hasOne(TokenScore::class)->latestOfMany('calculated_at');
    }

    public function holders(): HasMany
    {
        return $this->hasMany(HolderSnapshot::class);
    }

    public function trades(): HasMany
    {
        return $this->hasMany(TokenTrade::class);
    }

    public function candles(): HasMany
    {
        return $this->hasMany(OhlcvCandle::class);
    }

    public function riskFlags(): HasMany
    {
        return $this->hasMany(RiskFlag::class);
    }

    public function watchlistItem(): HasOne
    {
        return $this->hasOne(WatchlistItem::class);
    }
}
