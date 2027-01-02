<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    public function redirectToRoleSpace(Request $request): RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $request->user() ?? Auth::user();
        abort_unless($currentUser !== null, 401);

        return match ($currentUser->role) {
            'club' => redirect()->route('club.dashboard'),
            'agent_recruteur' => redirect()->route('agent.dashboard'),
            default => redirect()->route('joueur.dashboard'),
        };
    }

    public function joueurDashboard(): Response
    {
        return Inertia::render('PlayerDashboard');
    }

    public function agentDashboard(): Response
    {
        return Inertia::render('RecruiterDashboard');
    }

    public function clubDashboard(): Response
    {
        return Inertia::render('ClubDashboard');
    }
}
