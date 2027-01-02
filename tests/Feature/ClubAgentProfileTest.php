<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClubAgentProfileTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => $role, 'email' => "$role@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    public function test_club_gere_son_profil_sans_se_verifier(): void
    {
        $club = $this->user('club');
        $profil = $club->clubProfile()->create(['club_name' => 'AS Test', 'registration_number' => 'SECRET']);
        Sanctum::actingAs($club);

        $this->putJson('/api/v1/clubs/me', ['league' => 'D1', 'verification_status' => 'verifie'])->assertOk();
        $this->assertDatabaseHas('club_profiles', ['id' => $profil->id, 'league' => 'D1', 'verification_status' => 'en_attente']);
        $this->getJson("/api/v1/clubs/{$profil->id}")->assertOk()->assertJsonMissing(['registration_number' => 'SECRET']);
        $this->getJson('/api/v1/agents/me')->assertForbidden();
    }

    public function test_agent_gere_son_profil_et_joueur_refuse(): void
    {
        $agent = $this->user('agent_recruteur');
        $agent->agentProfile()->create([]);
        Sanctum::actingAs($agent);
        $this->putJson('/api/v1/agents/me', ['company' => 'Talents BF'])->assertOk()->assertJsonPath('data.company', 'Talents BF');

        Sanctum::actingAs($this->user('joueur'));
        $this->getJson('/api/v1/clubs/me')->assertForbidden();
        $this->getJson('/api/v1/agents/me')->assertForbidden();
    }

    public function test_inscriptions_web(): void
    {
        $base = ['password' => 'secret12345'];
        $this->post('/inscription/agent', $base + [
            'name' => 'Ali Agent', 'email' => 'a@test.local', 'license_number' => 'L1',
            'identity_document_type' => 'CNIB', 'identity_document_reference' => 'X',
        ])->assertRedirect();
        $this->assertDatabaseCount('agents', 1);

        $this->post('/inscription/joueur', $base + [
            'name' => 'Awa Test', 'email' => 'j@test.local',
            'free_agent_proof_type' => 'attestation', 'free_agent_proof_reference' => 'Y',
        ])->assertRedirect();
        $this->assertDatabaseHas('player_profiles', ['first_name' => 'Awa', 'last_name' => 'Test']);
    }
}
