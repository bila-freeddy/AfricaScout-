<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\Request;

class AgentProfileController extends Controller
{
    private const PUBLIC_FIELDS = ['id', 'company', 'country', 'verification_status'];

    public function index()
    {
        return response()->json(Agent::select(self::PUBLIC_FIELDS)->orderBy('id')->paginate(20));
    }

    public function show(Agent $agent)
    {
        return response()->json(['success' => true, 'data' => $agent->only(self::PUBLIC_FIELDS)]);
    }

    public function me(Request $request)
    {
        return response()->json(['success' => true, 'data' => $this->own($request)]);
    }

    public function updateMe(Request $request)
    {
        $agent = $this->own($request);
        $agent->update($request->validate([
            'company' => ['sometimes', 'nullable', 'string', 'max:255'],
            'country' => ['sometimes', 'nullable', 'string', 'max:120'],
        ]));

        return response()->json(['success' => true, 'data' => $agent->fresh()]);
    }

    private function own(Request $request): Agent
    {
        abort_unless($request->user()->role === 'agent_recruteur', 403, 'Réservé aux agents-recruteurs.');

        return $request->user()->agentProfile()->firstOrFail();
    }
}
