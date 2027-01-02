<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PlayerProfile;
use App\Models\Shortlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShortlistController extends Controller
{
    public function index(Request $request)
    {
        $this->checkRole($request);

        return response()->json(['success' => true, 'data' => Shortlist::where('user_id', $request->user()->id)->latest('id')->get()]);
    }

    public function store(Request $request)
    {
        $this->checkRole($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $shortlist = (new Shortlist)->forceFill($data + ['user_id' => $request->user()->id]);
        $shortlist->save();

        return response()->json(['success' => true, 'data' => $shortlist->fresh()], 201);
    }

    public function show(Request $request, int $shortlist)
    {
        $list = $this->own($request, $shortlist);
        $notes = DB::table('shortlist_players')->where('shortlist_id', $list->id)->pluck('notes', 'player_profile_id');
        $players = PlayerProfile::whereIn('id', $notes->keys())->get()
            ->map(fn ($p) => ['player' => $p, 'notes' => $notes[$p->id]]);

        return response()->json(['success' => true, 'data' => ['shortlist' => $list, 'players' => $players]]);
    }

    public function update(Request $request, int $shortlist)
    {
        $list = $this->own($request, $shortlist);
        $list->forceFill($request->validate(['name' => ['required', 'string', 'max:255']]))->save();

        return response()->json(['success' => true, 'data' => $list]);
    }

    public function destroy(Request $request, int $shortlist)
    {
        $this->own($request, $shortlist)->delete();

        return response()->noContent();
    }

    public function addPlayer(Request $request, int $shortlist)
    {
        $list = $this->own($request, $shortlist);
        $data = $request->validate([
            'player_profile_id' => ['required', 'integer', 'exists:player_profiles,id'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ]);

        DB::table('shortlist_players')->updateOrInsert(
            ['shortlist_id' => $list->id, 'player_profile_id' => $data['player_profile_id']],
            ['notes' => $data['notes'] ?? null]
        );

        return response()->json(['success' => true], 201);
    }

    public function removePlayer(Request $request, int $shortlist, int $player)
    {
        $list = $this->own($request, $shortlist);
        DB::table('shortlist_players')->where('shortlist_id', $list->id)->where('player_profile_id', $player)->delete();

        return response()->noContent();
    }

    private function checkRole(Request $request): void
    {
        abort_unless(in_array($request->user()->role, ['club', 'agent_recruteur'], true), 403, 'Réservé aux clubs et agents-recruteurs.');
    }

    // 404 pour la liste d'un autre : on ne révèle pas son existence.
    private function own(Request $request, int $id): Shortlist
    {
        $this->checkRole($request);

        return Shortlist::where('user_id', $request->user()->id)->findOrFail($id);
    }
}
