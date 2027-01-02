<?php

namespace Tests\Feature;

use App\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    private function player(array $extra = []): array
    {
        $user = $this->user('joueur', 'joueur');
        $profile = $user->playerProfile()->create(['first_name' => 'Awa', 'last_name' => 'Test'] + $extra);

        return [$user, $profile];
    }

    private function demande(User $club, PlayerProfile $profile): int
    {
        Sanctum::actingAs($club);

        return $this->postJson("/api/v1/players/{$profile->id}/assign-club")->assertCreated()->json('data.id');
    }

    private function confirme(User $user, int $transfer, int $attendu = 200): void
    {
        Sanctum::actingAs($user);
        $this->postJson("/api/v1/transfers/$transfer/confirm")->assertStatus($attendu);
    }

    public function test_joueur_libre_et_demandes_concurrentes(): void
    {
        [$joueur, $profil] = $this->player();
        $a = $this->user('club', 'a');
        $c = $this->user('club', 'c');
        $versA = $this->demande($a, $profil);
        $this->postJson("/api/v1/players/{$profil->id}/assign-club")->assertStatus(422);
        $versC = $this->demande($c, $profil);
        $this->assertNull($profil->fresh()->club_user_id);

        $this->confirme($c, $versC, 403);
        $this->confirme($joueur, $versA);
        $this->assertSame($a->id, $profil->fresh()->club_user_id);
        $this->confirme($joueur, $versC, 422);
    }

    public function test_club_vers_club_exige_joueur_et_club_actuel(): void
    {
        $a = $this->user('club', 'a');
        $b = $this->user('club', 'b');
        [$joueur, $profil] = $this->player(['club_user_id' => $a->id]);
        $id = $this->demande($b, $profil);

        $this->confirme($joueur, $id);
        $this->assertSame($a->id, $profil->fresh()->club_user_id);
        $this->confirme($a, $id);
        $this->assertSame($b->id, $profil->fresh()->club_user_id);
    }

    public function test_joueur_libre_avec_agent_exige_les_deux(): void
    {
        $agent = $this->user('agent_recruteur', 'agent');
        $club = $this->user('club', 'a');
        [$joueur, $profil] = $this->player(['agent_user_id' => $agent->id]);
        $id = $this->demande($club, $profil);

        $this->confirme($joueur, $id);
        $this->assertNull($profil->fresh()->club_user_id);
        $this->confirme($agent, $id);
        $this->assertSame($club->id, $profil->fresh()->club_user_id);
    }

    public function test_demande_perimee(): void
    {
        [$joueur, $profil] = $this->player();
        $id = $this->demande($this->user('club', 'a'), $profil);
        $profil->update(['club_user_id' => $this->user('club', 'b')->id]);

        $this->confirme($joueur, $id, 422);
    }
}
