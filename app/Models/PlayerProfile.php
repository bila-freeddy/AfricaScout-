<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlayerProfile extends Model
{
    // Supprimer un profil efface aussi ses fichiers.
    protected static function booted(): void
    {
        static::deleting(function (PlayerProfile $profile) {
            foreach ($profile->videos()->get() as $video) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete((string) $video->s3_key);
                $video->delete();
            }
            if ($profile->photo) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($profile->photo);
            }
        });
    }

    protected $fillable = [
        'user_id',

        'first_name',
        'last_name',
        'photo',
        'date_of_birth',
        'nationality',
        'bio',

        'position',
        'strong_foot',

        'height_cm',
        'weight_kg',

        'contract_end_date',

        'declares_free_agent',
        'free_agent_proof_type',
        'free_agent_proof_reference',

        'club_user_id',
        'agent_user_id',
        'pending_agent_user_id',

        'available',
    ];

    protected $hidden = ['free_agent_proof_type', 'free_agent_proof_reference'];

    protected $casts = [
        'date_of_birth'       => 'date',
        'contract_end_date'   => 'date',
        'declares_free_agent' => 'boolean',
        'available'           => 'boolean',
    ];

    protected $appends = [
    'age',
    'photo_url',
    'full_name',
    'initials',
    'contract_status',
    'has_agent',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(User::class, 'club_user_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_user_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(PlayerVideo::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth?->age;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo) {
            return null;
        }

        return asset('storage/' . $this->photo);
    }

    public function getFullNameAttribute(): string
    {
        return trim(
            $this->first_name . ' ' . $this->last_name
        );
    }

    public function getInitialsAttribute(): string
    {
        $firstInitial = $this->first_name
            ? substr($this->first_name, 0, 1)
            : '';

        $lastInitial = $this->last_name
            ? substr($this->last_name, 0, 1)
            : '';

        return strtoupper($firstInitial . $lastInitial);
    }

    
    public function getContractStatusAttribute(): string
    {
        if ($this->club_user_id) {
            return 'contracted';
    }
        if ($this->agent_user_id) {
        return 'with_agent';
    }
    return 'free';
    }

    public function getHasAgentAttribute(): bool
    {
        return $this->agent_user_id !== null;
    }




    public function pendingAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pending_agent_user_id');
    }    





    // Sous contrat : le club. Libre : le joueur, et son agent s'il en a un.
    public function canBeManagedBy(User $user): bool
    {
        if ($this->club_user_id) {
            return $user->id === $this->club_user_id;
        }

        return $user->id === $this->user_id || $user->id === $this->agent_user_id;
    }
}
