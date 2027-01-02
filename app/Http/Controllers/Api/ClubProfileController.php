<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClubProfile;
use Illuminate\Http\Request;

class ClubProfileController extends Controller
{
    private const PUBLIC_FIELDS = ['id', 'club_name', 'country', 'league', 'logo_url', 'verification_status'];

    public function index()
    {
        return response()->json(ClubProfile::select(self::PUBLIC_FIELDS)->orderBy('club_name')->paginate(20));
    }

    public function show(ClubProfile $clubProfile)
    {
        return response()->json(['success' => true, 'data' => $clubProfile->only(self::PUBLIC_FIELDS)]);
    }

    public function me(Request $request)
    {
        return response()->json(['success' => true, 'data' => $this->own($request)]);
    }

    public function updateMe(Request $request)
    {
        $profile = $this->own($request);
        $profile->update($request->validate([
            'club_name' => ['sometimes', 'required', 'string', 'max:255'],
            'country'   => ['sometimes', 'nullable', 'string', 'max:120'],
            'league'    => ['sometimes', 'nullable', 'string', 'max:255'],
            'logo_url'  => ['sometimes', 'nullable', 'url:https', 'max:255'],
        ]));

        return response()->json(['success' => true, 'data' => $profile->fresh()]);
    }

    private function own(Request $request): ClubProfile
    {
        abort_unless($request->user()->role === 'club', 403, 'Réservé aux clubs.');

        return $request->user()->clubProfile()->firstOrFail();
    }
}
