<?php

namespace Tests\Feature;

use App\Models\PlayerVideo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VideoAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $name): User
    {
        return User::create([
            'name' => $name, 'email' => "$name@test.local",
            'password' => 'secret12345', 'role' => $role,
        ]);
    }

    public function test_video_privee_et_lien_temporaire(): void
    {
        Storage::fake('local');
        $joueur = $this->user('joueur', 'joueur');
        $profil = $joueur->playerProfile()->create(['first_name' => 'Awa', 'last_name' => 'Test']);
        Storage::disk('local')->put('player-videos/a.mp4', 'contenu');
        $video = PlayerVideo::create([
            'player_profile_id' => $profil->id, 'title' => 'But', 's3_key' => 'player-videos/a.mp4',
        ]);

        // Sans compte : rien
        $this->getJson("/api/v1/players/videos/{$video->id}")->assertUnauthorized();
        $this->getJson("/api/v1/players/{$profil->id}")->assertOk()->assertJsonMissingPath('data.videos');
        $this->get("/api/v1/videos/{$video->id}/stream")->assertForbidden();

        // Connecté : lien signé, sans le chemin du fichier
        Sanctum::actingAs($this->user('agent_recruteur', 'agent'));
        $url = $this->getJson("/api/v1/players/videos/{$video->id}")
            ->assertOk()->assertJsonMissingPath('data.s3_key')->json('data.url');

        $this->get($url)->assertOk();
        $this->travel(31)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_envoi_sur_disque_prive(): void
    {
        Storage::fake('local');
        $joueur = $this->user('joueur', 'joueur');
        $joueur->playerProfile()->create(['first_name' => 'Awa', 'last_name' => 'Test']);
        Sanctum::actingAs($joueur);

        $this->post('/api/v1/players/me/videos', [
            'title' => 'But', 'video' => UploadedFile::fake()->create('v.mp4', 100, 'video/mp4'),
        ], ['Accept' => 'application/json'])->assertCreated();

        Storage::disk('local')->assertExists(PlayerVideo::first()->s3_key);
    }
}
