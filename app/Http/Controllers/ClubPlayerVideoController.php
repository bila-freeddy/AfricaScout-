<?php

namespace App\Http\Controllers;

use App\Models\PlayerProfile;
use App\Models\PlayerVideo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClubPlayerVideoController extends Controller
{
    /**
     * Permet à un club d'ajouter une vidéo au profil d'un joueur
     * dont il est responsable.
     *
     * Un joueur libre peut également gérer ses propres vidéos
     * via PlayerVideoController (API).
     */
    public function store(
        Request $request,
        PlayerProfile $playerProfile
    ): RedirectResponse {
        /** @var User|null $currentUser */
        $currentUser = $request->user() ?? Auth::user();
        abort_unless($currentUser !== null, 401);

        // Le club doit être le club associé au profil du joueur.
        abort_unless(
            $currentUser->role === 'club'
            && $playerProfile->club_user_id === $currentUser->id,
            403
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'video_url' => ['required', 'url:http,https', 'max:2048'],
        ]);

        PlayerVideo::query()->create([
            'player_profile_id' => $playerProfile->id,
            'title' => trim($validated['title']),
            's3_key' => trim($validated['video_url']),
        ]);

        return back();
    }
}
