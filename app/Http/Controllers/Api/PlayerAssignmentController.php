<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlayerProfile;
use App\Models\Transfer;
use Illuminate\Http\Request;

class PlayerAssignmentController extends Controller
{
    // POST /api/v1/players/{playerProfile}/assign-club
    // Un club initie une demande de transfert (Transfer pending) soumise aux confirmations requises.
    public function assignClub(Request $request, PlayerProfile $playerProfile)
    {
        $user = $request->user();
        abort_unless($user->role === 'club', 403, 'Réservé aux clubs.');

        if ($playerProfile->club_user_id === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Ce joueur est déjà dans votre club.',
            ], 422);
        }

        if (Transfer::where('player_profile_id', $playerProfile->id)->where('to_club_id', $user->id)->where('status', 'pending')->exists()) {
            return response()->json(['success' => false, 'message' => 'Une demande est déjà en attente.'], 422);
        }

        $transfer = \App\Models\Transfer::create([
            'player_profile_id'    => $playerProfile->id,
            'from_club_id'         => $playerProfile->club_user_id,
            'to_club_id'           => $user->id,
            'initiated_by_user_id' => $user->id,
            'status'               => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Demande créée, en attente des confirmations requises.',
            'data'    => $transfer,
        ], 201);
    }

    // POST /api/v1/players/{playerProfile}/assign-agent
    // Un agent propose une représentation à un joueur LIBRE (pas sous contrat).
    // N'active rien tant que le joueur n'a pas confirmé.
    public function assignAgent(Request $request, PlayerProfile $playerProfile)
    {
        abort_unless(
            $request->user()->role === 'agent_recruteur',
            403,
            'Réservé aux agents.'
    );

        if ($playerProfile->club_user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Ce joueur est sous contrat, passez par son club.',
            ], 422);
        }

        if ($playerProfile->agent_user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Ce joueur a déjà un agent.',
            ], 422);
        }

        $playerProfile->update(['pending_agent_user_id' => $request->user()->id]);

        return response()->json([
            'success' => true,
            'message' => 'Proposition envoyée, en attente de confirmation du joueur.',
        ]);
    }

    // POST /api/v1/players/me/confirm-agent
    public function confirmAgent(Request $request)
    {
        $profile = $request->user()->playerProfile;

        abort_if(!$profile || !$profile->pending_agent_user_id, 404, 'Aucune proposition en attente.');

        if ($profile->club_user_id) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de confirmer un agent : le joueur est désormais sous contrat.',
            ], 422);
        }

        $profile->update([
            'agent_user_id'         => $profile->pending_agent_user_id,
            'pending_agent_user_id' => null,
        ]);

        return response()->json(['success' => true, 'data' => $profile->fresh()]);
    }

    // POST /api/v1/players/me/reject-agent
    public function rejectAgent(Request $request)
    {
        $profile = $request->user()->playerProfile;

        abort_if(!$profile || !$profile->pending_agent_user_id, 404, 'Aucune proposition en attente.');

        $profile->update(['pending_agent_user_id' => null]);

        return response()->json(['success' => true]);
    }

    // POST /api/v1/transfers/{transfer}/confirm
    public function confirmTransfer(Request $request, Transfer $transfer)
    {
        $user = $request->user();
        $profile = $transfer->playerProfile;

        if (! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'Profil joueur introuvable.',
            ], 404);
        }

        if (in_array($transfer->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Ce transfert est déjà clôturé.',
            ], 422);
        }

        // Le joueur a changé de club depuis la demande : elle n'est plus valable.
        if ((int) $profile->club_user_id !== (int) $transfer->from_club_id) {
            return response()->json(['success' => false, 'message' => 'Demande périmée.'], 422);
        }

        $updates = [];

        if ($user->id === $profile->user_id) {
            $updates['player_confirmed'] = true;
            $updates['player_confirmed_at'] = now();
        }

        if ($transfer->from_club_id && $user->id === $transfer->from_club_id) {
            $updates['from_club_confirmed'] = true;
            $updates['from_club_confirmed_at'] = now();
        }

        if ($profile->agent_user_id && $user->id === $profile->agent_user_id) {
            $updates['agent_confirmed'] = true;
            $updates['agent_confirmed_at'] = now();
        }

        if ($updates === []) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $transfer->update($updates);
        $transfer->refresh();

        $needsFromClub = (bool) $transfer->from_club_id;
        $needsAgent = ! $needsFromClub && (bool) $profile->agent_user_id;

        $ready = $transfer->player_confirmed
            && (! $needsFromClub || $transfer->from_club_confirmed)
            && (! $needsAgent || $transfer->agent_confirmed);

        if ($ready) {
            $transfer->update([
                'status'       => 'completed',
                'completed_at' => now(),
            ]);
            $profile->update([
                'club_user_id' => $transfer->to_club_id,
            ]);

            Transfer::where('player_profile_id', $profile->id)->where('status', 'pending')
                ->update(['status' => 'cancelled']);
        }

        return response()->json([
            'success' => true,
            'data'    => $transfer->fresh(),
        ]);
    }

    // GET /api/v1/transfers : uniquement les demandes qui concernent l'utilisateur.
    public function indexTransfers(Request $request)
    {
        $id = $request->user()->id;

        $transfers = Transfer::with('playerProfile')
            ->where(fn ($q) => $q->where('from_club_id', $id)
                ->orWhere('to_club_id', $id)
                ->orWhereHas('playerProfile', fn ($p) => $p->where('user_id', $id)->orWhere('agent_user_id', $id)))
            ->latest('id')
            ->paginate(20)
            ->through(fn ($t) => $t->only(['id', 'player_profile_id', 'from_club_id', 'to_club_id', 'status',
                'player_confirmed', 'from_club_confirmed', 'agent_confirmed'])
                + ['player_name' => $t->playerProfile?->full_name]);

        return response()->json($transfers);
    }

    // POST /api/v1/transfers/{transfer}/reject : refus par une partie, ou retrait par le demandeur.
    public function rejectTransfer(Request $request, Transfer $transfer)
    {
        $id = $request->user()->id;
        $profile = $transfer->playerProfile;

        $allowed = $id === $transfer->from_club_id
            || $id === $transfer->to_club_id
            || ($profile && $id === $profile->user_id)
            || ($profile && ! $transfer->from_club_id && $id === $profile->agent_user_id);

        abort_unless($allowed, 403, 'Forbidden');
        abort_unless($transfer->status === 'pending', 422, 'Ce transfert est déjà clôturé.');

        $transfer->update(['status' => 'cancelled']);

        return response()->json(['success' => true]);
    }
}
