<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transfer extends Model
    {
        protected $fillable = [
        'player_profile_id',
        'from_club_id',
        'to_club_id',
        'initiated_by_user_id',
        'amount_usd',
        'commission_rate',
        'commission_amount',
        'status',
        'player_confirmed',
        'player_confirmed_at',
        'from_club_confirmed',
        'from_club_confirmed_at',
        'agent_confirmed',
        'agent_confirmed_at',
        'commission_signed',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'commission_signed'      => 'boolean',
            'player_confirmed'       => 'boolean',
            'from_club_confirmed'    => 'boolean',
            'agent_confirmed'        => 'boolean',
            'player_confirmed_at'    => 'datetime',
            'from_club_confirmed_at' => 'datetime',
            'agent_confirmed_at'     => 'datetime',
            'completed_at'           => 'datetime',
        ];
    }

    public function playerProfile(): BelongsTo
    {
        return $this->belongsTo(PlayerProfile::class);
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id');
}


    public function fromClub(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_club_id');
    }

    public function toClub(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_club_id');
    }
}