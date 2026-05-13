<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScanRun extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'endpoint_mix' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function apiCalls(): HasMany
    {
        return $this->hasMany(ApiCall::class);
    }

    public function tokens(): BelongsToMany
    {
        return $this->belongsToMany(Token::class, 'scan_run_tokens')
            ->withPivot(['rank', 'score', 'classification', 'components'])
            ->withTimestamps();
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class);
    }
}
