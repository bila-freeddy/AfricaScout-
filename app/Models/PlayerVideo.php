<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerVideo extends Model
{
    protected $fillable = [
        'player_profile_id',
        'title',
        's3_key',
        'thumbnail_url',
        'duration_seconds',
        'views_count',
        'is_highlight',
        'order',
    ];

    protected $hidden = ['s3_key'];

    protected $appends = ['url'];

    // Lien externe tel quel, sinon lien signé valable 30 minutes.
    public function getUrlAttribute(): ?string
    {
        if (! $this->s3_key) {
            return null;
        }

        if (preg_match('#^https?://#i', $this->s3_key)) {
            return $this->s3_key;
        }

        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'videos.stream', now()->addMinutes(30), ['playerVideo' => $this->id]
        );
    }

    protected function casts(): array
    {
        return [
            'is_highlight' => 'boolean',
        ];
    }

    public function playerProfile(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class);
    }
}