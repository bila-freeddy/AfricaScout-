<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransferListTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    public function test_liste_isolee_et_refus(): void
    {
        $joueur = $this->user('joueur', 'joueur');
        $profil = $joueur->playerProfile()->create(['first_name' => 'Awa', 'last_name' => 'Test']);
        $club = $this->user('club', 'a');
        $intrus = $this->user('club', 'intrus');

        Sanctum::actingAs($club);
        $id = $this->postJson("/api/v1/players/{$profil->id}/assign-club")->assertCreated()->json('data.id');

        Sanctum::actingAs($intrus);
        $this->getJson('/api/v1/transfers')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/transfers/$id/reject")->assertForbidden();

        Sanctum::actingAs($joueur->fresh());
        $this->getJson('/api/v1/transfers')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->postJson("/api/v1/transfers/$id/reject")->assertOk();
        $this->postJson("/api/v1/transfers/$id/confirm")->assertStatus(422);
        $this->assertNull($profil->fresh()->club_user_id);
    }
}
