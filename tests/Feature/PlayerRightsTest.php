<?php

namespace Tests\Feature;

use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlayerRightsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    private function modifie(User $user, string $url, int $attendu): void
    {
        Sanctum::actingAs($user->fresh());
        $this->putJson($url, ['bio' => 'x'])->assertStatus($attendu);
    }

    public function test_droits_selon_la_situation(): void
    {
        $joueur = $this->user('joueur', 'joueur');
        $agent = $this->user('agent_recruteur', 'agent');
        $club = $this->user('club', 'club');
        $profil = PlayerProfile::create([
            'user_id' => $joueur->id, 'first_name' => 'Awa', 'last_name' => 'Test',
            'date_of_birth' => '2005-01-01', 'nationality' => 'BFA',
            'position' => 'ST', 'strong_foot' => 'right',
        ]);
        $url = "/api/v1/players/{$profil->id}";

        // Libre sans agent
        $this->modifie($joueur, $url, 200);
        $this->modifie($agent, $url, 403);
        $this->modifie($club, $url, 403);

        // Libre avec agent
        $profil->update(['agent_user_id' => $agent->id]);
        $this->modifie($joueur, $url, 200);
        $this->modifie($agent, $url, 200);

        // Sous contrat
        $profil->update(['club_user_id' => $club->id]);
        $this->modifie($club, $url, 200);
        $this->modifie($joueur, $url, 403);
        $this->modifie($agent, $url, 403);
        $this->modifie($joueur, '/api/v1/players/me', 403);
    }
}
