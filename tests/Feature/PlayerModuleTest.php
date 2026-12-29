<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlayerModuleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => $role, 'email' => "$role@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    public function test_creation_modification_et_proposition_agent(): void
    {
        Sanctum::actingAs($this->user('joueur'));
        $id = $this->postJson('/api/v1/players', [
            'first_name' => 'Awa', 'last_name' => 'Test', 'date_of_birth' => '2005-01-01',
            'nationality' => 'BFA', 'position' => 'ST', 'strong_foot' => 'right',
        ])->assertCreated()->json('data.id');

        $this->putJson('/api/v1/players/me', ['bio' => 'Attaquante'])->assertOk();

        $agent = $this->user('agent_recruteur');
        Sanctum::actingAs($agent);
        $this->postJson("/api/v1/players/$id/assign-agent")->assertOk();
        $this->assertDatabaseHas('player_profiles', ['id' => $id, 'pending_agent_user_id' => $agent->id]);
    }
}
