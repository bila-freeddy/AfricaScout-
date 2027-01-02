<?php

namespace Tests\Feature;

use App\Models\PlayerVideo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    public function test_sous_contrat_seul_admin_supprime(): void
    {
        Storage::fake('local');
        $club = $this->user('club', 'club');
        $joueur = $this->user('joueur', 'joueur');
        $profil = $joueur->playerProfile()->create([
            'first_name' => 'Awa', 'last_name' => 'Test', 'club_user_id' => $club->id,
        ]);
        $url = "/api/v1/players/{$profil->id}";

        Sanctum::actingAs($joueur);
        $this->deleteJson($url)->assertForbidden();
        Sanctum::actingAs($club);
        $this->deleteJson($url)->assertForbidden();
        Sanctum::actingAs($this->user('admin', 'admin'));
        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseMissing('player_profiles', ['id' => $profil->id]);
    }

    public function test_joueur_libre_supprime_profil_et_fichiers(): void
    {
        Storage::fake('local');
        $joueur = $this->user('joueur', 'joueur');
        $profil = $joueur->playerProfile()->create(['first_name' => 'Awa', 'last_name' => 'Test']);
        Storage::disk('local')->put('player-videos/a.mp4', 'contenu');
        PlayerVideo::create([
            'player_profile_id' => $profil->id, 'title' => 'But', 's3_key' => 'player-videos/a.mp4',
        ]);

        Sanctum::actingAs($joueur);
        $this->deleteJson("/api/v1/players/{$profil->id}")->assertNoContent();
        Storage::disk('local')->assertMissing('player-videos/a.mp4');
        $this->assertDatabaseCount('player_videos', 0);
    }
}
