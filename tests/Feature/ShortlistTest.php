<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShortlistTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    public function test_cycle_complet_et_isolation(): void
    {
        $player = $this->user('joueur', 'joueur')->playerProfile()->create(['first_name' => 'Awa', 'last_name' => 'Test']);

        Sanctum::actingAs($this->user('club', 'club'));
        $id = $this->postJson('/api/v1/shortlists', ['name' => 'Attaquants'])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/shortlists/$id/players", ['player_profile_id' => $player->id, 'notes' => 'Rapide'])->assertCreated();
        $this->getJson("/api/v1/shortlists/$id")->assertOk()->assertJsonPath('data.players.0.notes', 'Rapide');
        $this->putJson("/api/v1/shortlists/$id", ['name' => 'Ailiers'])->assertOk();

        Sanctum::actingAs($this->user('agent_recruteur', 'autre'));
        $this->getJson("/api/v1/shortlists/$id")->assertNotFound();
        $this->deleteJson("/api/v1/shortlists/$id")->assertNotFound();

        Sanctum::actingAs($this->user('joueur', 'curieux'));
        $this->getJson('/api/v1/shortlists')->assertForbidden();

        Sanctum::actingAs(User::where('name', 'club')->first());
        $this->deleteJson("/api/v1/shortlists/$id/players/{$player->id}")->assertNoContent();
        $this->deleteJson("/api/v1/shortlists/$id")->assertNoContent();
        $this->assertDatabaseCount('shortlists', 0);
    }
}
